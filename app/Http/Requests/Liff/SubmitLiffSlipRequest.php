<?php

namespace App\Http\Requests\Liff;

use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SubmitLiffSlipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_token' => ['required', 'string', 'max:4096'],
            'slip' => ['required', ...ImageUploadService::validationRules()],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
