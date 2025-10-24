<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class TransferRequest extends FormRequest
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
            'from_user_id' => [
                'required',
                'integer',
                'exists:users,id',
                'different:to_user_id'
            ],
            'to_user_id' => [
                'required',
                'integer',
                'exists:users,id',
                'different:from_user_id'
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
            'from_user_id.required' => 'ID отправителя обязателен',
            'from_user_id.integer' => 'ID отправителя должен быть числом',
            'from_user_id.exists' => 'Отправитель с указанным ID не найден',
            'from_user_id.different' => 'Нельзя перевести средства самому себе',

            'to_user_id.required' => 'ID получателя обязателен',
            'to_user_id.integer' => 'ID получателя должен быть числом',
            'to_user_id.exists' => 'Получатель с указанным ID не найден',
            'to_user_id.different' => 'Нельзя перевести средства самому себе',

            'amount.required' => 'Сумма перевода обязательна',
            'amount.numeric' => 'Сумма должна быть числом',
            'amount.min' => 'Минимальная сумма перевода составляет 0.01',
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
            'from_user_id' => 'ID отправителя',
            'to_user_id' => 'ID получателя',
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
        // убираем лишние пробелы и приводим к строке
        if ($this->has('amount')) {
            $this->merge([
                'amount' => trim((string)$this->amount)
            ]);
        }
    }

    /**
     * Configure the validator instance.
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->from_user_id === $this->to_user_id) {
                $validator->errors()->add(
                    'to_user_id',
                    'Отправитель и получатель не могут быть одним и тем же пользователем'
                );
            }
        });
    }
}
