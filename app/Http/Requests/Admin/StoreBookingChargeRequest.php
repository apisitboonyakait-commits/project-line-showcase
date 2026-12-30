<?php

namespace App\Http\Requests\Admin;

use App\Services\Admin\ImageUploadService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingChargeRequest extends FormRequest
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
            'category' => ['required', 'string', 'in:addon,damage,other'],
            'addon_id' => ['nullable', 'integer', 'exists:addons,id'],
            'title_snapshot' => ['required_without:addon_id', 'nullable', 'string', 'max:180'],
            'unit_price' => ['nullable', 'numeric', 'min:0.01', 'max:9999999'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:50'],
            'note' => ['nullable', 'string', 'max:500'],
            'evidence' => ['nullable', ...ImageUploadService::validationRules()],
            'notify_customer' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'notify_customer' => $this->boolean('notify_customer'),
        ]);
    }
}
