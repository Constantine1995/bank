<?php

namespace App\Services\Operations;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\UserNotFoundException;
use App\Repositories\Interfaces\BalanceRepositoryInterface;
use App\Repositories\Interfaces\TransactionRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

readonly class WithdrawOperation implements BalanceOperationInterface
{
    /**
     * @param BalanceRepositoryInterface $balanceRepository
     * @param TransactionRepositoryInterface $transactionRepository
     */
    public function __construct(
        private BalanceRepositoryInterface     $balanceRepository,
        private TransactionRepositoryInterface $transactionRepository
    )
    {
    }

    /**
     * @param array $data
     * @return array
     */
    public function execute(array $data): array
    {
        return DB::transaction(function () use ($data) {
            $userId = $data['user_id'];
            $amount = $data['amount'];
            $comment = $data['comment'] ?? null;

            $balance = $this->balanceRepository->lockAndFind($userId);

            if (!$balance) {
                throw new UserNotFoundException("Пользователь с id {$userId} не имеет баланса");
            }

            $balanceBefore = (string)$balance->balance;

            if (bccomp($balanceBefore, $amount, 4) < 0) {
                throw new InsufficientBalanceException(
                    "Недостаточно средств. Баланс: {$balanceBefore}, запрошено: {$amount}"
                );
            }

            $balanceAfter = bcsub($balanceBefore, $amount, 4);
            $balance->balance = $balanceAfter;
            $balance->save();

            $transaction = $this->transactionRepository->create([

                'user_id' => $userId,
                'type' => 'withdraw',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'comment' => $comment,
            ]);

            Log::info('Withdrawal completed', [
                'user_id' => $userId,
                'amount' => $amount,
                'transaction_id' => $transaction->id
            ]);

            return [
                'transaction_id' => $transaction->id,
                'user_id' => $userId,
                'type' => 'withdraw',
                'amount' => $amount,
                'balance' => $balanceAfter,
                'comment' => $comment,
                'created_at' => $transaction->created_at,
            ];
        }, attempts: 3);
    }
}
