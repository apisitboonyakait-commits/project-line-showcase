<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class UpdateBankAccountRequest extends BaseBankAccountRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return array_merge($this->baseRules(), [
            'admin_password' => ['required', 'string', 'current_password:admin'],
        ]);
    }

    public function messages(): array
    {
        return [
            'admin_password.current_password' => 'รหัสผ่านแอดมินไม่ถูกต้อง ไม่สามารถแก้ไขบัญชีรับโอนได้',
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateAccountNumberDigits($validator),
        ];
    }
}
