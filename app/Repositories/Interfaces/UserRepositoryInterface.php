<?php

namespace App\Repositories\Interfaces;

use App\Models\User;

interface UserRepositoryInterface
{
    /**
     * Поиск по id
     *
     * @param int $userId
     * @return User|null
     */
    public function find(int $userId): ?User;
}
