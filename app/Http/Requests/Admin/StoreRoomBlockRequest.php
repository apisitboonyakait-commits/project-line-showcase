<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreRoomBlockRequest extends FormRequest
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
            'room_unit_id' => ['required', 'integer', 'exists:room_units,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $startRaw = $this->input('start_date');
                if ($startRaw && ! $validator->errors()->has('start_date') && Carbon::parse((string) $startRaw)->startOfDay()->lt(now()->subYear()->startOfDay())) {
                    $validator->errors()->add('start_date', 'วันเริ่มปิดซ่อมย้อนหลังเกิน 1 ปีไม่ถูกต้อง');
                }
            },
        ];
    }
}
