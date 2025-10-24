<?php

namespace App\Services\Operations;

use App\Exceptions\InsufficientBalanceException;
use App\Repositories\Interfaces\BalanceRepositoryInterface;
use App\Repositories\Interfaces\TransactionRepositoryInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

readonly class TransferOperation implements BalanceOperationInterface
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
            $fromUserId = $data['from_user_id'];
            $toUserId = $data['to_user_id'];
            $amount = $data['amount'];
            $comment = $data['comment'] ?? null;
            $currency = $data['currency'] ?? 'RUB';

            $fromBalance = $this->balanceRepository->findOrCreate(
                $fromUserId,
                ['balance' => '0.0000', 'currency' => $currency]
            );

            $toBalance = $this->balanceRepository->findOrCreate(
                $toUserId,
                ['balance' => '0.0000', 'currency' => $currency]
            );

            $fromBalanceBefore = (string)$fromBalance->balance;
            $toBalanceBefore = (string)$toBalance->balance;

            if (bccomp($fromBalanceBefore, $amount, 4) < 0) {
                throw new InsufficientBalanceException(
                    "Недостаточно средств для перевода"
                );
            }

            $fromBalanceAfter = bcsub($fromBalanceBefore, $amount, 4);
            $toBalanceAfter = bcadd($toBalanceBefore, $amount, 4);

            $fromBalance->balance = $fromBalanceAfter;
            $fromBalance->save();

            $toBalance->balance = $toBalanceAfter;
            $toBalance->save();

            $fromTransaction = $this->transactionRepository->create([
                'user_id' => $fromUserId,
                'type' => 'transfer_out',
                'amount' => $amount,
                'balance_before' => $fromBalanceBefore,
                'balance_after' => $fromBalanceAfter,
                'comment' => $comment,
            ]);

            $toTransaction = $this->transactionRepository->create([
                'user_id' => $toUserId,
                'type' => 'transfer_in',
                'amount' => $amount,
                'balance_before' => $toBalanceBefore,
                'balance_after' => $toBalanceAfter,
                'related_transaction_id' => $fromTransaction->id,
                'comment' => $comment,
            ]);

            $this->transactionRepository->update($fromTransaction, [
                'related_transaction_id' => $toTransaction->id
            ]);

            Log::info('Transfer completed', [
                'from_user_id' => $fromUserId,
                'to_user_id' => $toUserId,
                'amount' => $amount,
            ]);

            return [
                'from_transaction_id' => $fromTransaction->id,
                'to_transaction_id' => $toTransaction->id,
                'from_user_id' => $fromUserId,
                'to_user_id' => $toUserId,
                'amount' => $amount,
                'from_balance' => $fromBalanceAfter,
                'to_balance' => $toBalanceAfter,
                'comment' => $comment,
                'created_at' => $fromTransaction->created_at,
            ];
        }, attempts: 3);
    }
}
