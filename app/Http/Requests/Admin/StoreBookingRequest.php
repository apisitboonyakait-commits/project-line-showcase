<?php

namespace App\Http\Requests\Admin;

use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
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
            'room_unit_id' => ['nullable', 'integer', 'exists:room_units,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'source' => ['nullable', 'string', 'in:admin,line,walk_in,phone'],
            'booking_status' => ['nullable', 'integer', 'in:0,1,2'],
            'line_user_id' => ['nullable', 'integer', 'exists:line_users,id'],
            'check_in_date' => ['required', 'date'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'guests_count' => ['required', 'integer', 'min:1', 'max:20'],
            'discount_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'note' => ['nullable', 'string', 'max:2000'],
            'addons' => ['nullable', 'array', 'max:20'],
            'addons.*.addon_id' => ['required', 'integer', 'exists:addons,id'],
            'addons.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $roomId = $this->integer('room_id');
                $guestsCount = $this->integer('guests_count');
                if ($roomId > 0 && $guestsCount > 0) {
                    $room = Room::query()->select(['id', 'name', 'max_guests'])->find($roomId);
                    if ($room && $guestsCount > (int) $room->max_guests) {
                        $validator->errors()->add(
                            'guests_count',
                            "ห้อง {$room->name} รองรับผู้เข้าพักได้สูงสุด {$room->max_guests} ท่าน"
                        );
                    }
                }

                $checkInRaw = $this->input('check_in_date');
                if ($checkInRaw && ! $validator->errors()->has('check_in_date')) {
                    $checkIn = Carbon::parse((string) $checkInRaw)->startOfDay();
                    if ($checkIn->lt(now()->subYear()->startOfDay())) {
                        $validator->errors()->add('check_in_date', 'วันเช็กอินย้อนหลังเกิน 1 ปีไม่ถูกต้อง');
                    }
                }
            },
        ];
    }
}
