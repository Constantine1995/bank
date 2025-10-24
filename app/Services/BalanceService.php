<?php

namespace App\Services;

use App\Exceptions\UserNotFoundException;
use App\Repositories\Interfaces\BalanceRepositoryInterface;
use App\Repositories\Interfaces\TransactionRepositoryInterface;
use App\Repositories\Interfaces\UserRepositoryInterface;
use App\Services\Operations\DepositOperation;
use App\Services\Operations\TransferOperation;
use App\Services\Operations\WithdrawOperation;

readonly class BalanceService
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
     * @param int $userId
     * @param string $amount
     * @param string|null $comment
     * @return array
     */
    public function deposit(int $userId, string $amount, ?string $comment = null): array
    {
        $operation = new DepositOperation($this->userRepository, $this->balanceRepository, $this->transactionRepository);
        return $operation->execute([
            'user_id' => $userId,
            'amount' => $amount,
            'comment' => $comment,
        ]);
    }

    /**
     * @param int $userId
     * @param string $amount
     * @param string|null $comment
     * @return array
     */
    public function withdraw(int $userId, string $amount, ?string $comment = null): array
    {
        $operation = new WithdrawOperation($this->balanceRepository, $this->transactionRepository);
        return $operation->execute([
            'user_id' => $userId,
            'amount' => $amount,
            'comment' => $comment,
        ]);
    }

    public function transfer(
        int     $fromUserId,
        int     $toUserId,
        string  $amount,
        ?string $comment = null
    ): array
    {

        $operation = new TransferOperation($this->balanceRepository, $this->transactionRepository);
        return $operation->execute([
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'amount' => $amount,
            'comment' => $comment,
        ]);
    }


    /**
     * @param int $userId
     * @return array
     * @throws UserNotFoundException
     */
    public function getBalance(int $userId): array
    {
        $balance = $this->balanceRepository->lockAndFind($userId);

        if (!$balance) {
            throw new UserNotFoundException("Пользователь с id {$userId} не найден");
        }

        return [
            'user_id' => $userId,
            'balance' => $balance->balance,
            'currency' => $balance->currency ?? 'RUB',
        ];
    }
}
