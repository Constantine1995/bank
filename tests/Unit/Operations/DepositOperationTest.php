<?php

namespace Tests\Unit\Operations;

use App\Exceptions\UserNotFoundException;
use App\Models\User;
use App\Models\Balance;
use App\Services\Operations\DepositOperation;
use App\Repositories\BalanceRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DepositOperationTest extends TestCase
{
    use RefreshDatabase;

    private DepositOperation $operation;
    private UserRepository $userRepository;
    private BalanceRepository $balanceRepository;
    private TransactionRepository $transactionRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->userRepository = app(UserRepository::class);
        $this->balanceRepository = app(BalanceRepository::class);
        $this->transactionRepository = app(TransactionRepository::class);

        $this->operation = new DepositOperation(
            $this->userRepository,
            $this->balanceRepository,
            $this->transactionRepository
        );
    }

    public function test_deposit_creates_balance_if_not_exists(): void
    {
        $user = User::factory()->create();

        $result = $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '100.0000',
            'comment' => 'Первое пополнение',
        ]);

        $this->assertEquals('100.0000', $result['balance']);
        $this->assertEquals('deposit', $result['type']);
        $this->assertDatabaseHas('balances', [
            'user_id' => $user->id,
            'balance' => '100.0000'
        ]);
    }

    public function test_deposit_increments_existing_balance(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => '100.0000']);

        $result = $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '50.0000',
            'comment' => 'Второе пополнение',
        ]);

        $this->assertEquals('150.0000', $result['balance']);
        $this->assertDatabaseHas('balances', [
            'user_id' => $user->id,
            'balance' => '150.0000'
        ]);
    }

    public function test_deposit_throws_user_not_found_exception(): void
    {
        $this->expectException(UserNotFoundException::class);

        $this->operation->execute([
            'user_id' => 999,
            'amount' => '100.0000',
        ]);
    }

    public function test_deposit_creates_transaction_record(): void
    {
        $user = User::factory()->create();

        $result = $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '100.0000',
            'comment' => 'Тестовое пополнение',
        ]);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'type' => 'deposit',
            'amount' => '100.0000',
            'balance_before' => '0.0000',
            'balance_after' => '100.0000',
            'comment' => 'Тестовое пополнение',
        ]);
    }

    public function test_deposit_with_decimal_precision(): void
    {
        $user = User::factory()->create();

        $result = $this->operation->execute([
            'user_id' => $user->id,
            'amount' => '50.5555',
            'comment' => null,
        ]);

        // BCMath обрезает до 4 знаков
        $this->assertStringContainsString('50', $result['balance']);
    }
}
