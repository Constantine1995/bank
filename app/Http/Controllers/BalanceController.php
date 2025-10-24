<?php

namespace App\Http\Controllers;

use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\UserNotFoundException;
use App\Http\Requests\DepositRequest;
use App\Http\Requests\TransferRequest;
use App\Http\Requests\WithdrawRequest;
use App\Http\Resources\ResponseResource;
use App\Services\BalanceService;

class BalanceController extends Controller
{
    /**
     * @param BalanceService $balanceService
     */
    public function __construct(
        private readonly BalanceService $balanceService
    )
    {
    }

    /**
     * Начислить деньги пользователю
     *
     * @param DepositRequest $request
     * @return ResponseResource
     */
    public function deposit(DepositRequest $request): ResponseResource
    {
        try {
            $data = $this->balanceService->deposit(
                $request->input('user_id'),
                $request->input('amount'),
                $request->input('comment')
            );

            return new ResponseResource($data);
        } catch (\Exception $e) {
            return new ResponseResource(null, false, $e->getMessage(), 500);
        }
    }

    /**
     * Перевести деньги пользователю
     *
     * @param WithdrawRequest $request
     * @return ResponseResource
     */
    public function withdraw(WithdrawRequest $request): ResponseResource
    {
        try {
            $data = $this->balanceService->withdraw(
                $request->input('user_id'),
                $request->input('amount'),
                $request->input('comment')
            );

            return new ResponseResource($data);
        } catch (InsufficientBalanceException $e) {
            return new ResponseResource(null, false, $e->getMessage(), 409);
        } catch (UserNotFoundException $e) {
            return new ResponseResource(null, false, $e->getMessage(), 404);
        } catch (\Exception $e) {
            return new ResponseResource(null, false, 'Внутренняя ошибка сервера', 500);
        }
    }

    /**
     * Перевести деньги между двумя пользователями
     *
     * @param TransferRequest $request
     * @return ResponseResource
     */
    public function transfer(TransferRequest $request): ResponseResource
    {
        try {
            $data = $this->balanceService->transfer(
                $request->input('from_user_id'),
                $request->input('to_user_id'),
                $request->input('amount'),
                $request->input('comment')
            );

            return new ResponseResource($data);
        } catch (InsufficientBalanceException $e) {
            return new ResponseResource(null, false, $e->getMessage(), 409);
        } catch (UserNotFoundException $e) {
            return new ResponseResource(null, false, $e->getMessage(), 404);
        } catch (\Exception $e) {
            return new ResponseResource(null, false, 'Внутренняя ошибка сервера', 500);
        }
    }

    /**
     * Проверить баланс пользователя по id
     *
     * @param int $userId
     * @return ResponseResource
     */
    public function balance(int $userId): ResponseResource
    {
        try {
            $data = $this->balanceService->getBalance($userId);

            return new ResponseResource($data);
        } catch (UserNotFoundException $e) {
            return new ResponseResource(null, false, $e->getMessage(), 404);
        } catch (\Exception $e) {
            return new ResponseResource(null, false, 'Внутренняя ошибка сервера', 500);
        }
    }
}
