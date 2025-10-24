<?php

namespace Tests\Unit\Operations;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\UserNotFoundException;
use App\Models\User;
use App\Models\Balance;
use App\Services\Operations\WithdrawOperation;
use App\Repositories\BalanceRepository;
use App\Repositories\TransactionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WithdrawOperationTest extends TestCase
{
    use RefreshDatabase;

    private WithdrawOperation $operation;
    private BalanceRepository $balanceRepository;
    private TransactionRepository $transactionRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->balanceRepository = app(BalanceRepository::class);
        $this->transactionRepository = app(TransactionRepository::class);

        $this->operation = new WithdrawOperation(
            $this->balanceRepository,
            $this->transactionRepository
        );
    }

    public function test_withdraw_decrements_balance(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => '200.0000']);

        $result = $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '75.0000',
            'comment' => 'Списание',
        ]);

        $this->assertEquals('125.0000', $result['balance']);
        $this->assertDatabaseHas('balances', [
            'user_id' => $user->id,
            'balance' => '125.0000'
        ]);
    }

    public function test_withdraw_throws_insufficient_balance_exception(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => '50.0000']);

        $this->expectException(InsufficientBalanceException::class);
        $this->expectExceptionMessage('Недостаточно средств');

        $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '100.0000',
        ]);
    }

    public function test_withdraw_throws_user_not_found_exception(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->operation->execute([
            'user_id' => 999,
            'amount' => '50.0000',
        ]);
    }

    public function test_withdraw_creates_transaction_record(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => '200.0000']);

        $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '50.0000',
            'comment' => 'Покупка',
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'type' => 'withdraw',
            'amount' => '50.0000',
            'balance_before' => '200.0000',
            'balance_after' => '150.0000',
        ]);
    }

    public function test_withdraw_exact_amount(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => '100.0000']);

        $result = $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '100.0000',
        ]);

        $this->assertEquals('0.0000', $result['balance']);
    }
}
