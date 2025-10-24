<?php

use App\Http\Controllers\BalanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:60,1'])->group(function () {
    Route::post('/deposit', [BalanceController::class, 'deposit']);
    Route::post('/withdraw', [BalanceController::class, 'withdraw']);
    Route::post('/transfer', [BalanceController::class, 'transfer']);
    Route::get('/balance/{user_id}', [BalanceController::class, 'balance']);
});


