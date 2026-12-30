<?php

namespace App\Http\Requests\Admin;

use App\Models\BankAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class StoreBankAccountRequest extends BaseBankAccountRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->baseRules(), [
            'is_active' => ['nullable', 'boolean'],
        ]);
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (BankAccount::query()->count() >= BankAccount::MAX_ACCOUNTS) {
                    $validator->errors()->add(
                        'bank_name',
                        'เพิ่มบัญชีรับโอนได้สูงสุด '.BankAccount::MAX_ACCOUNTS.' บัญชีเท่านั้น'
                    );
                }

                $this->validateAccountNumberDigits($validator);
            },
        ];
    }
}
