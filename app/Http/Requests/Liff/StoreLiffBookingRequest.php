<?php

namespace App\Http\Requests\Liff;

use App\Models\Addon;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLiffBookingRequest extends FormRequest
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
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'check_in_date' => ['required', 'date', 'after_or_equal:today'],
            'check_out_date' => ['required', 'date', 'after:check_in_date'],
            'guests_count' => ['required', 'integer', 'min:1', 'max:20'],
            'customer_name' => ['required', 'string', 'max:150'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'addons' => ['nullable', 'array', 'max:20'],
            'addons.*.addon_id' => ['required', 'integer'],
            'addons.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $roomId = $this->integer('room_id');
                $guestsCount = $this->integer('guests_count');

                if ($roomId > 0) {
                    $room = Room::query()
                        ->select(['id', 'name', 'max_guests', 'is_active'])
                        ->find($roomId);

                    if (! $room || ! $room->is_active) {
                        $validator->errors()->add('room_id', 'ประเภทห้องนี้ยังไม่เปิดให้จองในขณะนี้');
                    } elseif ($guestsCount > (int) $room->max_guests) {
                        $validator->errors()->add(
                            'guests_count',
                            "ห้อง {$room->name} รองรับผู้เข้าพักได้สูงสุด {$room->max_guests} ท่าน"
                        );
                    }
                }

                $checkInRaw = $this->input('check_in_date');
                $checkOutRaw = $this->input('check_out_date');
                if ($checkInRaw && $checkOutRaw && ! $validator->errors()->has('check_in_date') && ! $validator->errors()->has('check_out_date')) {
                    $checkIn = Carbon::parse((string) $checkInRaw)->startOfDay();
                    $checkOut = Carbon::parse((string) $checkOutRaw)->startOfDay();
                    if ($checkIn->diffInDays($checkOut) > 60) {
                        $validator->errors()->add('check_out_date', 'จองออนไลน์ติดต่อกันได้สูงสุด 60 คืน หากพักนานกว่านี้กรุณาทักแชทเจ้าหน้าที่');
                    }
                }

                $rawAddons = $this->input('addons');
                if (is_array($rawAddons) && $rawAddons !== []) {
                    $quantitiesById = collect($rawAddons)
                        ->groupBy(fn ($row) => (int) ($row['addon_id'] ?? 0))
                        ->map(fn ($rows) => (int) $rows->sum(fn ($r) => (int) ($r['quantity'] ?? 0)));

                    $allowed = Addon::query()
                        ->select(['id', 'name', 'max_quantity'])
                        ->forLiff()
                        ->whereIn('id', $quantitiesById->keys()->all())
                        ->get()
                        ->keyBy('id');

                    foreach ($quantitiesById as $addonId => $totalQty) {
                        /** @var Addon|null $addon */
                        $addon = $allowed->get($addonId);
                        if (! $addon) {
                            $validator->errors()->add('addons', 'พบบริการเสริมที่ปิดให้บริการหรือไม่พร้อมจองผ่าน LINE');
                            break;
                        }
                        if ($totalQty > (int) $addon->max_quantity) {
                            $validator->errors()->add('addons', "{$addon->name} เลือกได้สูงสุด {$addon->max_quantity} รายการ");
                            break;
                        }
                    }
                }
            },
        ];
    }
}
