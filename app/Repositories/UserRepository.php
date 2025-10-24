<?php

namespace App\Repositories;

use App\Models\User;
use App\Repositories\Interfaces\UserRepositoryInterface;

class UserRepository implements UserRepositoryInterface
{
    /**
     * @param int $userId
     * @return User|null
     */
    public function find(int $userId): ?User
    {
        return User::find($userId);
    }
}
