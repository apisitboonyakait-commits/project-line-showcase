<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreRoomUnitRequest extends FormRequest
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
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'room_number' => ['required', 'string', 'max:30', 'unique:room_units,room_number'],
            'floor' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'integer', 'in:0,1'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
