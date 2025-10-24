<?php

namespace App\Services\Operations;

use App\Exceptions\UserNotFoundException;
use App\Repositories\Interfaces\BalanceRepositoryInterface;
use App\Repositories\Interfaces\TransactionRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

readonly class DepositOperation implements BalanceOperationInterface
{
    /**
     * @param UserRepositoryInterface $userRepository
     * @param BalanceRepositoryInterface $balanceRepository
     * @param TransactionRepositoryInterface $transactionRepository
     */
    public function __construct(
        private UserRepositoryInterface        $userRepository,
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
            $currency = $data['currency'] ?? 'RUB';

            $user = $this->userRepository->find($userId);

            if (!$user) {
                throw new UserNotFoundException("Пользователь с id {$userId} не найден");
            }

            $balance = $this->balanceRepository->findOrCreate(
                $userId,
                ['balance' => '0.0000', 'currency' => $currency]
            );

            $balanceBefore = (string)$balance->balance;
            $balanceAfter = bcadd($balanceBefore, $amount, 4);

            $balance->balance = $balanceAfter;
            $balance->save();

            $transaction = $this->transactionRepository->create([
                'user_id' => $userId,
                'type' => 'deposit',
                'amount' => $amount,
                'balance_before' => $balanceBefore,
                'balance_after' => $balanceAfter,
                'comment' => $comment,
            ]);

            Log::info('Deposit completed', [
                'user_id' => $userId,
                'amount' => $amount,
                'transaction_id' => $transaction->id
            ]);

            return [
                'transaction_id' => $transaction->id,
                'user_id' => $userId,
                'type' => 'deposit',
                'amount' => $amount,
                'balance' => $balanceAfter,
                'comment' => $comment,
                'created_at' => $transaction->created_at,
            ];
        }, attempts: 3);
    }
}
