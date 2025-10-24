<?php

namespace Tests\Unit;

use App\Services\BalanceService;
use App\Models\User;
use App\Models\Balance;
use App\Exceptions\UserNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BalanceServiceTest extends TestCase
{
    use RefreshDatabase;

    private BalanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(BalanceService::class);
    }

    public function test_get_balance_returns_user_balance(): void
    {
        $user = User::factory()->create();
        Balance::create(['user_id' => $user->id, 'balance' => '250.5000']);

        $result = $this->service->getBalance($user->id);

        $this->assertEquals($user->id, $result['user_id']);
        $this->assertEquals('250.5000', $result['balance']);
        $this->assertEquals('RUB', $result['currency']);
    }

    public function test_get_balance_throws_user_not_found(): void
    {
        $this->expectException(UserNotFoundException::class);
        $this->service->getBalance(999);
    }
}
