<?php

namespace App\Repositories\Interfaces;

use App\Models\Balance;

interface BalanceRepositoryInterface
{
    /**
     * Найти или создать баланс для пользователя.
     *
     * @param int $userId
     * @param array $defaults
     * @return Balance
     */
    public function findOrCreate(int $userId, array $defaults): Balance;

    /**
     * Найти и "заблокировать" баланс пользователя.
     *
     * @param int $userId
     * @return Balance|null
     */
    public function lockAndFind(int $userId): ?Balance;
}
