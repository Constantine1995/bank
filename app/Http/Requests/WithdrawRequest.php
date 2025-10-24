<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class WithdrawRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id'
            ],
            'amount' => [
                'required',
                'numeric',
                'min:0.01',
                'max:999999999999.9999',
                'regex:/^\d+(\.\d{1,4})?$/'
            ],
            'comment' => [
                'nullable',
                'string',
                'max:500'
            ],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'user_id.required' => 'ID пользователя обязателен',
            'user_id.integer' => 'ID пользователя должен быть числом',
            'user_id.exists' => 'Пользователь с указанным ID не найден',

            'amount.required' => 'Сумма списания обязательна',
            'amount.numeric' => 'Сумма должна быть числом',
            'amount.min' => 'Минимальная сумма списания составляет 0.01',
            'amount.max' => 'Сумма превышает допустимый лимит',
            'amount.regex' => 'Сумма может содержать максимум 4 знака после запятой',

            'comment.string' => 'Комментарий должен быть строкой',
            'comment.max' => 'Комментарий не может быть длиннее 500 символов',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     */
    public function attributes(): array
    {
        return [
            'user_id' => 'ID пользователя',
            'amount' => 'сумма',
            'comment' => 'комментарий',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Ошибка валидации данных',
                'errors' => $validator->errors()
            ], 400)
        );
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $this->merge([
                'amount' => trim((string)$this->amount)
            ]);
        }
    }
}
