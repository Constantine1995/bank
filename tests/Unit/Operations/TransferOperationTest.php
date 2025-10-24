<?php

namespace Tests\Unit\Operations;

use App\Exceptions\InsufficientBalanceException;
use App\Models\User;
use App\Models\Balance;
use App\Models\Transaction;
use App\Services\Operations\TransferOperation;
use App\Repositories\BalanceRepository;
use App\Repositories\TransactionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TransferOperationTest extends TestCase
{
    use RefreshDatabase;

    private TransferOperation $operation;
    private BalanceRepository $balanceRepository;
    private TransactionRepository $transactionRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->balanceRepository = app(BalanceRepository::class);
        $this->transactionRepository = app(TransactionRepository::class);

        $this->operation = new TransferOperation(
            $this->balanceRepository,
            $this->transactionRepository
        );
    }

    public function test_transfer_decrements_sender_and_increments_receiver(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        Balance::create(['user_id' => $sender->id, 'balance' => '200.0000']);
        Balance::create(['user_id' => $receiver->id, 'balance' => '50.0000']);

        $result = $this->operation->execute([
            'from_user_id' => $sender->id,
            'to_user_id' => $receiver->id,
            'amount' => '75.0000',
            'comment' => 'Перевод',
        ]);

        $this->assertEquals('125.0000', $result['from_balance']);
        $this->assertEquals('125.0000', $result['to_balance']);

        $this->assertDatabaseHas('balances', [
            'user_id' => $sender->id,
            'balance' => '125.0000'
        ]);
        $this->assertDatabaseHas('balances', [
            'user_id' => $receiver->id,
            'balance' => '125.0000'
        ]);
    }

    public function test_transfer_creates_related_transactions(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        Balance::create(['user_id' => $sender->id, 'balance' => '200.0000']);

        $this->operation->execute([
            'from_user_id' => $sender->id,
            'to_user_id' => $receiver->id,
            'amount' => '100.0000',
        ]);

        $outTransaction = Transaction::where('type', 'transfer_out')->first();
        $inTransaction = Transaction::where('type', 'transfer_in')->first();

        $this->assertEquals($outTransaction->id, $inTransaction->related_transaction_id);
        $this->assertEquals($inTransaction->id, $outTransaction->related_transaction_id);
    }

    public function test_transfer_throws_insufficient_balance(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        Balance::create(['user_id' => $sender->id, 'balance' => '50.0000']);

        $this->expectException(InsufficientBalanceException::class);

        $this->operation->execute([
            'from_user_id' => $sender->id,
            'to_user_id' => $receiver->id,
            'amount' => '100.0000',
        ]);
    }

    public function test_transfer_creates_receiver_balance_if_not_exists(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        Balance::create(['user_id' => $sender->id, 'balance' => '200.0000']);

        $this->operation->execute([
            'from_user_id' => $sender->id,
            'to_user_id' => $receiver->id,
            'amount' => '100.0000',
        ]);

        $this->assertDatabaseHas('balances', [
            'user_id' => $receiver->id,
            'balance' => '100.0000'
        ]);
    }
}
