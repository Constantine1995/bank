<?php

namespace App\Repositories;

use App\Models\Balance;
use App\Repositories\Interfaces\BalanceRepositoryInterface;

class BalanceRepository implements BalanceRepositoryInterface
{
    /**
     * @param int $userId
     * @param array $defaults
     * @return Balance
     */
    public function findOrCreate(int $userId, array $defaults): Balance
    {
        return Balance::lockForUpdate()->firstOrCreate(
            ['user_id' => $userId],
            $defaults
        );
    }

    /**
     * @param int $userId
     * @return Balance|null
     */
    public function lockAndFind(int $userId): ?Balance
    {
        return Balance::lockForUpdate()->where('user_id', $userId)->first();
    }
}
