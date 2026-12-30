<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVisualSettingRequest extends FormRequest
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
            'key' => ['required', 'string', 'max:100', 'exists:settings,key'],
            'value_th' => ['nullable', 'string', 'max:2000'],
            'value_en' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', ...ImageUploadService::validationRules()],
        ];
    }
}
