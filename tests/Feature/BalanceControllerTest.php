<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Balance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_deposit_success()
    {
        $user = User::factory()->create();

        $data = [
            'user_id' => $user->id,
            'amount' => 100.00,
            'comment' => 'Тестовое пополнение',
        ];

        $response = $this->postJson('/api/deposit', $data);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $user->id,
                    'type' => 'deposit',
                    'amount' => '100.0000',
                    'balance' => '100.0000',
                ],
            ]);

        $this->assertDatabaseHas('balances', [
            'user_id' => $user->id,
            'balance' => '100.0000',
        ]);
    }

    /**
     * Ошибка валидации (сумма меньше минимума)
     */
    public function test_deposit_validation_error()
    {
        $data = [
            'user_id' => 999,
            'amount' => 0.001,
        ];

        $response = $this->postJson('/api/deposit', $data);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Ошибка валидации',
                'errors' => [
                    'amount' => ['Минимальная сумма операции 0.01'],
                ],
            ]);
    }

    public function test_deposit_user_not_found_validation()
    {
        $data = [
            'user_id' => 999,
            'amount' => 100.00,
        ];

        $response = $this->postJson('/api/deposit', $data);

        $response->assertStatus(400)
        ->assertJson([
            'success' => false,
            'message' => 'Ошибка валидации',
            'errors' => [
                'user_id' => ['Пользователь не найден']
            ]
        ]);
    }

    public function test_withdraw_success()
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => 200.00]);

        $data = [
            'user_id' => $user->id,
            'amount' => 100.00,
            'comment' => 'Тестовое списание',
        ];

        $response = $this->postJson('/api/withdraw', $data);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.balance', '100.0000');

        $this->assertDatabaseHas('balances', [
            'user_id' => $user->id,
            'balance' => '100.0000',
        ]);
    }

    public function test_withdraw_insufficient_balance()
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => 50.00]);

        $data = [
            'user_id' => $user->id,
            'amount' => 100,
        ];

        $response = $this->postJson('/api/withdraw', $data);

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'data' => null,
                'message' => 'Недостаточно средств. Баланс: 50.0000, запрошено: 100',
            ]);
    }

    public function test_withdraw_user_not_found_validation()
    {
        $data = [
            'user_id' => 999,
            'amount' => 100.00,
        ];

        $response = $this->postJson('/api/withdraw', $data);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'Ошибка валидации данных',
                'errors' => [
                    "user_id" => [
                        "Пользователь с указанным ID не найден"
                    ]
                ]
            ]);
    }

    public function test_transfer_success()
    {
        $fromUser = User::factory()->create();
        $toUser = User::factory()->create();
        Balance::create(['user_id' => $fromUser->id, 'balance' => 200.00]);
        Balance::create(['user_id' => $toUser->id, 'balance' => 0.00]);

        $data = [
            'from_user_id' => $fromUser->id,
            'to_user_id' => $toUser->id,
            'amount' => 100.00,
            'comment' => 'Тестовый перевод',
        ];

        $response = $this->postJson('/api/transfer', $data);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.from_balance', '100.0000')
            ->assertJsonPath('data.to_balance', '100.0000');

        $this->assertDatabaseHas('balances', ['user_id' => $fromUser->id, 'balance' => '100.0000']);
        $this->assertDatabaseHas('balances', ['user_id' => $toUser->id, 'balance' => '100.0000']);
    }

    public function test_transfer_insufficient_balance()
    {
        $fromUser = User::factory()->create();
        $toUser = User::factory()->create();
        Balance::create(['user_id' => $fromUser->id, 'balance' => 50.00]);

        $data = [
            'from_user_id' => $fromUser->id,
            'to_user_id' => $toUser->id,
            'amount' => 100.00,
        ];

        $response = $this->postJson('/api/transfer', $data);

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'message' => 'Недостаточно средств для перевода',
            ]);
    }

    public function test_transfer_same_user()
    {
        $user = User::factory()->create();

        $data = [
            'from_user_id' => $user->id,
            'to_user_id' => $user->id,
            'amount' => 100.00,
        ];

        $response = $this->postJson('/api/transfer', $data);

        $response->assertStatus(400)
            ->assertJsonPath('errors.to_user_id', ['Нельзя перевести средства самому себе', 'Отправитель и получатель не могут быть одним и тем же пользователем']);
    }

    public function test_get_balance_success()
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => 150.00]);

        $response = $this->getJson("/api/balance/{$user->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'user_id' => $user->id,
                    'balance' => '150.0000',
                    'currency' => 'RUB',
                ],
            ]);
    }

    public function test_get_balance_user_not_found()
    {
        $response = $this->getJson('/api/balance/999');

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'Пользователь с id 999 не найден',
            ]);
    }
}
