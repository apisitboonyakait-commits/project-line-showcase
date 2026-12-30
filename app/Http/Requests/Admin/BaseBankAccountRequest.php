<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

abstract class BaseBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function baseRules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:30'],
            'account_name_th' => ['required', 'string', 'max:150'],
            'account_name_en' => ['nullable', 'string', 'max:150'],
            'account_number' => ['required', 'string', 'max:60'],
            'is_promptpay' => ['nullable', 'boolean'],
            'logo' => ['nullable', ...ImageUploadService::validationRules()],
        ];
    }

    protected function validateAccountNumberDigits(Validator $validator): void
    {
        $digits = preg_replace('/\D+/', '', (string) $this->input('account_number')) ?? '';
        if (strlen($digits) < 6) {
            $validator->errors()->add('account_number', 'กรุณาระบุเลขบัญชีหรือหมายเลขพร้อมเพย์ให้ครบถ้วน (อย่างน้อย 6 หลัก)');
        }
    }
}
