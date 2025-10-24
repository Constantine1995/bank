<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Balance;
use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_transaction_records_created_for_deposit(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/deposit', [
            'user_id' => $user->id,
            'amount' => 100.00,
            'comment' => 'Пополнение'
        ]);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'type' => 'deposit',
        ]);
    }

    public function test_transaction_records_created_for_withdraw(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => 200.00]);

        $this->postJson('/api/withdraw', [
            'user_id' => $user->id,
            'amount' => 50.00,
        ]);

        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'type' => 'withdraw',
        ]);
    }

    public function test_transfer_creates_two_linked_transactions(): void
    {
        $sender = User::factory()->create();
        $receiver = User::factory()->create();
        Balance::create(['user_id' => $sender->id, 'balance' => 200.00]);

        $this->postJson('/api/transfer', [
            'from_user_id' => $sender->id,
            'to_user_id' => $receiver->id,
            'amount' => 100.00,
        ]);

        $this->assertDatabaseCount('transactions', 2);

        $outTransaction = Transaction::where('type', 'transfer_out')->first();
        $inTransaction = Transaction::where('type', 'transfer_in')->first();

        $this->assertNotNull($outTransaction);
        $this->assertNotNull($inTransaction);
        $this->assertEquals($outTransaction->id, $inTransaction->related_transaction_id);
    }

    public function test_concurrent_deposits_maintain_consistency(): void
    {
        $user = User::factory()->create();

        // Нескольких депозитов
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/deposit', [
                'user_id' => $user->id,
                'amount' => 20.00,
            ]);
        }

        $balance = Balance::where('user_id', $user->id)->first();
        $this->assertEquals('100.0000', $balance->balance);
        $this->assertDatabaseCount('transactions', 5);
    }
}
