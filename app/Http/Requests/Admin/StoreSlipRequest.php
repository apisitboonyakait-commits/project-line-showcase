<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSlipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'slip' => ['required', ...ImageUploadService::validationRules()],
            'amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'payment_type' => ['nullable', 'string', 'in:deposit,balance,full'],
            'method' => ['nullable', 'string', 'in:transfer,cash,card'],
            'trans_ref' => ['nullable', 'string', 'max:120'],
            'sender_name' => ['nullable', 'string', 'max:150'],
            'sender_bank' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
