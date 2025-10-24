<?php

namespace App\Services\Operations;

interface BalanceOperationInterface
{
    /**
     * @param array $data (user_id, amount, comment)
     * @return array
     */
    public function execute(array $data): array;
}
