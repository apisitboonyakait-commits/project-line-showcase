<?php

namespace App\Services\Booking;

use App\Models\Addon;
use App\Models\AdminNotification;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\BookingLog;
use App\Models\BookingPayment;
use App\Models\LineUser;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomUnit;
use App\Services\Line\LineBookingNotifier;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public const DEFAULT_HOLD_HOURS = 2;

    public const DEFAULT_HOLD_MINUTES = 30;

    public function __construct(
        private readonly BookingAvailabilityService $availability,
        private readonly BookingPaymentService $paymentService,
        private readonly LineBookingNotifier $notifier,
        private readonly PrivateSlipStorageService $storage,
    ) {}

    /**
     * สร้างใบจองห้องพักใหม่พร้อม Lock เลขห้องว่าง (001, 002...) ภายใต้ DB::transaction()
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?int $adminId = null): Booking
    {
        $checkIn = Carbon::parse($data['check_in_date'])->startOfDay();
        $checkOut = Carbon::parse($data['check_out_date'])->startOfDay();
        $nights = (int) $checkIn->diffInDays($checkOut);

        if ($nights < 1) {
            throw ValidationException::withMessages([
                'check_out_date' => 'วันเช็กเอาต์ต้องหลังวันเช็กอินอย่างน้อย 1 คืน',
            ]);
        }

        $source = (string) ($data['source'] ?? 'admin');
        $isLineSource = $source === 'line';
        $isOnlineSelfBooking = $isLineSource && $adminId === null;

        $booking = DB::transaction(function () use ($data, $checkIn, $checkOut, $nights, $adminId, $source, $isLineSource, $isOnlineSelfBooking): Booking {
            if ($isOnlineSelfBooking && ! empty($data['line_user_id'])) {
                $lockedLineUser = LineUser::query()
                    ->whereKey((int) $data['line_user_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                $maxUnpaidHolds = (int) ($data['max_unpaid_holds'] ?? 2);
                $activeUnpaidHoldCount = Booking::query()
                    ->where('line_user_id', $lockedLineUser->id)
                    ->where('booking_status', Booking::STATUS_PENDING)
                    ->where('paid_amount', '<=', 0)
                    ->whereDoesntHave('payments', fn ($q) => $q->where('status', BookingPayment::STATUS_PENDING_REVIEW))
                    ->count();

                if ($activeUnpaidHoldCount >= $maxUnpaidHolds) {
                    throw ValidationException::withMessages([
                        'booking_limit' => "คุณมีรายการจองที่รอชำระเงินอยู่ครบ {$maxUnpaidHolds} รายการแล้ว กรุณาชำระเงินหรือยกเลิกรายการเดิมก่อนจองเพิ่ม",
                    ]);
                }

                $lockedLineUser->update([
                    'full_name' => trim((string) $data['customer_name']),
                    'phone' => filled($data['customer_phone'] ?? null) ? trim((string) $data['customer_phone']) : $lockedLineUser->phone,
                    'last_seen_at' => now(),
                ]);
            }

            $room = Room::query()->findOrFail($data['room_id']);
            $checkInStr = $checkIn->toDateString();
            $checkOutStr = $checkOut->toDateString();

            if (! empty($data['room_unit_id'])) {
                $unit = RoomUnit::query()
                    ->where('id', (int) $data['room_unit_id'])
                    ->where('room_id', $room->id)
                    ->lockForUpdate()
                    ->first();

                if (! $unit || ! $this->availability->isUnitAvailable($unit->id, $checkInStr, $checkOutStr)) {
                    throw ValidationException::withMessages([
                        'room_unit_id' => 'เลขห้องที่เลือกไม่ว่างหรือถูกปิดซ่อมในช่วงวันที่ดังกล่าว กรุณาเลือกเลขห้องอื่น',
                    ]);
                }
            } else {
                $unit = $this->availability->lockFirstAvailableUnit($room->id, $checkInStr, $checkOutStr);
                if (! $unit) {
                    throw ValidationException::withMessages([
                        'room_id' => "ห้องพักประเภท {$room->name} เต็มทุกเลขห้องในช่วงวันที่ {$checkInStr} ถึง {$checkOutStr}",
                    ]);
                }
            }

            $priceSnapshot = (float) $room->price_per_night;
            $subtotal = round($priceSnapshot * $nights, 2);

            $preparedCharges = $this->prepareInitialAddonCharges($data['addons'] ?? [], $nights, $adminId);
            $extrasAmount = round(collect($preparedCharges)->sum('total_price'), 2);

            $discount = round(max(0, (float) ($data['discount_amount'] ?? 0)), 2);
            if ($discount > ($subtotal + $extrasAmount)) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'ส่วนลดต้องไม่เกินราคาห้องพักและบริการเสริมรวมกัน',
                ]);
            }
            $totalAmount = round($subtotal + $extrasAmount - $discount, 2);

            // Walk-in / Admin คีย์เอง: ไม่ตั้ง expires_at กันระบบยกเลิกทิ้งเอง และเลือกสถานะเริ่มต้นได้
            $initialStatus = Booking::STATUS_PENDING;
            if (! $isOnlineSelfBooking && isset($data['booking_status'])) {
                $requestedStatus = (int) $data['booking_status'];
                if (in_array($requestedStatus, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN], true)) {
                    $initialStatus = $requestedStatus;
                }
            }

            $expiresAt = $isOnlineSelfBooking && $initialStatus === Booking::STATUS_PENDING
                ? now()->addMinutes(self::DEFAULT_HOLD_MINUTES)
                : null;

            $booking = Booking::query()->create([
                'booking_code' => $this->generateUniqueCode(),
                'room_id' => $room->id,
                'room_unit_id' => $unit->id,
                'line_user_id' => $data['line_user_id'] ?? null,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_phone' => filled($data['customer_phone'] ?? null) ? trim((string) $data['customer_phone']) : null,
                'source' => $source,
                'check_in_date' => $checkInStr,
                'check_out_date' => $checkOutStr,
                'nights' => $nights,
                'guests_count' => (int) ($data['guests_count'] ?? 2),
                'room_name_snapshot' => $room->name,
                'price_per_night_snapshot' => $priceSnapshot,
                'subtotal' => $subtotal,
                'extras_amount' => $extrasAmount,
                'discount_amount' => $discount,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'booking_status' => $initialStatus,
                'payment_status' => Booking::PAYMENT_UNPAID,
                'expires_at' => $expiresAt,
                'note' => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
            ]);

            if ($preparedCharges !== []) {
                $now = now();
                $rows = array_map(fn (array $row) => array_merge($row, [
                    'booking_id' => $booking->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]), $preparedCharges);
                BookingCharge::query()->insert($rows);
            }

            BookingLog::query()->create([
                'booking_id' => $booking->id,
                'admin_id' => $adminId,
                'action' => 'booking_created',
                'new_status' => $booking->bookingStatusLabel(),
                'amount' => $totalAmount,
                'note' => "จองห้อง {$room->name} — ห้อง {$unit->room_number} ({$nights} คืน)",
            ]);

            if ($isLineSource) {
                AdminNotification::query()->create([
                    'type' => 'booking_created',
                    'booking_id' => $booking->id,
                    'title' => "จองห้อง {$room->name} — ห้อง {$unit->room_number}",
                    'message' => "{$booking->booking_code} · {$booking->customer_name} ({$checkIn->format('d/m')}–{$checkOut->format('d/m')})",
                    'is_read' => false,
                ]);
            }

            $booking->setRelation('room', $room);
            $booking->setRelation('roomUnit', $unit);
            if (isset($lockedLineUser)) {
                $booking->setRelation('lineUser', $lockedLineUser);
            } elseif ($booking->line_user_id) {
                $booking->loadMissing('lineUser');
            }

            return $booking;
        });

        if ($isOnlineSelfBooking && $booking->line_user_id) {
            $this->notifier->notifyBookingCreatedFromLiff($booking);
        }

        return $booking;
    }

    /**
     * เปลี่ยนสถานะใบจอง (ยืนยัน / เช็กอิน / เช็กเอาต์ / ยกเลิก) ภายใต้ Transaction
     */
    public function updateStatus(Booking $booking, int $newStatus, ?string $reason, ?int $adminId): Booking
    {
        $oldLabel = $booking->bookingStatusLabel();

        $updated = DB::transaction(function () use ($booking, $newStatus, $reason, $adminId, &$oldLabel): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $oldLabel = $locked->bookingStatusLabel();

            if ($newStatus === Booking::STATUS_CANCELLED && trim((string) $reason) === '') {
                throw ValidationException::withMessages([
                    'cancel_reason' => 'กรุณาระบุเหตุผลการยกเลิกใบจอง',
                ]);
            }

            $isOldNonHolding = ! in_array($locked->booking_status, Booking::ACTIVE_HOLD_STATUSES, true);
            $isNewHolding = in_array($newStatus, Booking::ACTIVE_HOLD_STATUSES, true);

            if ($locked->booking_status === Booking::STATUS_CANCELLED && $newStatus !== Booking::STATUS_CANCELLED) {
                if (! in_array($newStatus, [Booking::STATUS_PENDING, Booking::STATUS_CONFIRMED], true)) {
                    throw ValidationException::withMessages([
                        'booking_status' => 'กรุณาเปลี่ยนสถานะจาก "ยกเลิก" กลับเป็น "รอยืนยัน" หรือ "ยืนยันแล้ว" ก่อนดำเนินการอื่น',
                    ]);
                }
            }

            // เมื่อเปลี่ยนกลับจาก ยกเลิก (4) หรือ เช็กเอาต์แล้ว (3) -> สถานะที่ถือสิทธิ์ห้อง ต้องตรวจห้องว่างซ้ำเสมอ
            if ($isOldNonHolding && $isNewHolding) {
                $unit = RoomUnit::query()->whereKey($locked->room_unit_id)->lockForUpdate()->first();
                if (! $unit || $unit->status !== RoomUnit::STATUS_AVAILABLE || ! $this->availability->isUnitAvailable(
                    $locked->room_unit_id,
                    $locked->check_in_date->toDateString(),
                    $locked->check_out_date->toDateString(),
                    $locked->id
                )) {
                    $unitNo = $unit?->room_number ?? '-';
                    throw ValidationException::withMessages([
                        'booking_status' => "ไม่สามารถเปลี่ยนกลับเป็นสถานะใช้งานได้ เนื่องจากห้อง {$unitNo} ไม่ว่างหรือถูกปิดซ่อมในช่วง {$locked->check_in_date->toDateString()} ถึง {$locked->check_out_date->toDateString()} แล้ว",
                    ]);
                }
            }

            $updates = ['booking_status' => $newStatus];
            if ($newStatus === Booking::STATUS_CANCELLED) {
                $updates['cancel_reason'] = trim((string) $reason);
            } elseif ($locked->booking_status === Booking::STATUS_CANCELLED) {
                $updates['cancel_reason'] = null;
                if ($newStatus === Booking::STATUS_PENDING && $locked->source === 'line' && $locked->expires_at === null) {
                    $updates['expires_at'] = now()->addMinutes(self::DEFAULT_HOLD_MINUTES);
                }
            }
            if (in_array($newStatus, [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN, Booking::STATUS_CHECKED_OUT], true)) {
                $updates['expires_at'] = null;
            }

            $locked->update($updates);

            BookingLog::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $adminId,
                'action' => 'status_changed',
                'old_status' => $oldLabel,
                'new_status' => $locked->bookingStatusLabel(),
                'note' => filled($reason) ? trim((string) $reason) : null,
            ]);

            $locked->loadMissing('roomUnit:id,room_number');
            if ($locked->line_user_id) {
                $locked->loadMissing('lineUser');
            }

            return $locked;
        });

        $this->notifier->notifyStatusChanged($updated, $oldLabel, $reason);

        return $updated;
    }

    /**
     * ลูกค้ายกเลิกใบจองของตัวเองผ่าน LINE LIFF แบบ Atomic Lock (กัน Race กับการแนบสลิป/อนุมัติ)
     */
    public function cancelByLiffOwner(Booking $booking, int $lineUserId, ?string $reason = null): Booking
    {
        $oldLabel = $booking->bookingStatusLabel();
        $cancelReason = filled($reason) ? trim((string) $reason) : 'ลูกค้ายกเลิกการจองเองผ่าน LINE LIFF';

        $updated = DB::transaction(function () use ($booking, $lineUserId, $cancelReason, &$oldLabel): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $oldLabel = $locked->bookingStatusLabel();

            if ((int) $locked->line_user_id !== $lineUserId) {
                throw ValidationException::withMessages([
                    'booking' => 'คุณไม่มีสิทธิ์ยกเลิกใบจองรายการนี้',
                ]);
            }

            $hasPendingSlip = $locked->payments()
                ->where('status', BookingPayment::STATUS_PENDING_REVIEW)
                ->exists();

            if ($locked->booking_status !== Booking::STATUS_PENDING || (float) $locked->paid_amount > 0 || $hasPendingSlip) {
                throw ValidationException::withMessages([
                    'booking' => 'ไม่สามารถยกเลิกรายการนี้ผ่านหน้าเว็บได้ เนื่องจากมีการแนบสลิปหรือยืนยันแล้ว กรุณาทักแชทเจ้าหน้าที่',
                ]);
            }

            $locked->update([
                'booking_status' => Booking::STATUS_CANCELLED,
                'cancel_reason' => $cancelReason,
                'expires_at' => null,
            ]);

            BookingLog::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => null,
                'action' => 'status_changed',
                'old_status' => $oldLabel,
                'new_status' => $locked->bookingStatusLabel(),
                'note' => $cancelReason,
            ]);

            AdminNotification::query()->create([
                'type' => 'booking_cancelled',
                'booking_id' => $locked->id,
                'title' => "ลูกค้ายกเลิกการจอง: {$locked->booking_code}",
                'message' => "{$locked->customer_name} ยกเลิกห้อง {$locked->room_name_snapshot} คืนห้องว่างแล้ว",
                'is_read' => false,
            ]);

            return $locked->load([
                'room:id,name,slug,image_url',
                'roomUnit:id,room_number,floor',
                'lineUser',
                'payments:id,booking_id,status,amount,reject_reason',
            ]);
        });

        $this->notifier->notifyStatusChanged($updated, $oldLabel, $cancelReason);

        return $updated;
    }

    /**
     * ย้ายเลขห้องของใบจอง (เช่น จาก 001 -> 004) พร้อมตรวจวันทับซ้อนภายใต้ Transaction
     */
    public function moveUnit(
        Booking $booking,
        int $targetUnitId,
        ?string $note,
        ?int $adminId,
        bool $allowCrossRoom = false,
        bool $recalculatePrice = false,
    ): Booking {
        $oldNumber = '-';
        $newNumber = '-';

        $updated = DB::transaction(function () use ($booking, $targetUnitId, $note, $adminId, $allowCrossRoom, $recalculatePrice, &$oldNumber, &$newNumber): Booking {
            $locked = Booking::query()->whereKey($booking->id)->with('roomUnit')->lockForUpdate()->firstOrFail();

            if ($locked->booking_status === Booking::STATUS_CANCELLED || $locked->booking_status === Booking::STATUS_CHECKED_OUT) {
                throw ValidationException::withMessages([
                    'room_unit_id' => 'ไม่สามารถย้ายเลขห้องสำหรับใบจองที่ยกเลิกหรือเช็กเอาต์แล้ว',
                ]);
            }

            $targetUnit = RoomUnit::query()->with('room')->whereKey($targetUnitId)->lockForUpdate()->firstOrFail();

            if ($targetUnit->room_id !== $locked->room_id && ! $allowCrossRoom) {
                throw ValidationException::withMessages([
                    'room_unit_id' => 'เลขห้องปลายทางอยู่คนละประเภทห้อง กรุณาเลือกเลขห้องในประเภทเดียวกัน หรือเลือก "อนุญาตย้ายข้ามประเภทห้อง"',
                ]);
            }

            if (! $this->availability->isUnitAvailable(
                $targetUnit->id,
                $locked->check_in_date->toDateString(),
                $locked->check_out_date->toDateString(),
                $locked->id
            )) {
                throw ValidationException::withMessages([
                    'room_unit_id' => "ห้อง {$targetUnit->room_number} ไม่ว่างในช่วงวันที่ของใบจองนี้",
                ]);
            }

            $oldNumber = $locked->roomUnit?->room_number ?? '-';
            $newNumber = $targetUnit->room_number;
            $updates = [
                'room_id' => $targetUnit->room_id,
                'room_unit_id' => $targetUnit->id,
                'room_name_snapshot' => $targetUnit->room?->name ?? $locked->room_name_snapshot,
            ];

            if ($targetUnit->room_id !== $locked->room_id && $recalculatePrice && $targetUnit->room) {
                $newRate = round((float) $targetUnit->room->price_per_night, 2);
                $newSubtotal = round($newRate * $locked->nights, 2);
                $updates['price_per_night_snapshot'] = $newRate;
                $updates['subtotal'] = $newSubtotal;
                $updates['total_amount'] = round(max(0.0, $newSubtotal + (float) $locked->extras_amount - (float) $locked->discount_amount), 2);
            }

            $locked->update($updates);

            if (isset($updates['total_amount'])) {
                $this->paymentService->recalculateBookingLedger($locked);
            }

            BookingLog::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $adminId,
                'action' => 'unit_moved',
                'old_status' => "ห้อง {$oldNumber}",
                'new_status' => "ห้อง {$targetUnit->room_number}",
                'note' => filled($note) ? trim((string) $note) : "ย้ายจากห้อง {$oldNumber} ไปห้อง {$targetUnit->room_number}",
            ]);

            $locked->setRelation('roomUnit', $targetUnit);
            if ($targetUnit->room) {
                $locked->setRelation('room', $targetUnit->room);
            }
            if ($locked->line_user_id) {
                $locked->loadMissing('lineUser');
            }

            return $locked;
        });

        $this->notifier->notifyUnitMoved($updated, $oldNumber, $newNumber);

        return $updated;
    }

    /**
     * เพิ่มรายการบริการเสริม (Add-on) หรือค่าเสียหาย/ปรับ (Damage) เข้าใบจอง + คำนวณยอดรวมใหม่แบบ Atomic
     *
     * @param  array<string, mixed>  $data
     */
    public function addCharge(Booking $booking, array $data, ?UploadedFile $evidence, ?int $adminId): BookingCharge
    {
        $category = (string) ($data['category'] ?? BookingCharge::CATEGORY_ADDON);
        if (! in_array($category, [BookingCharge::CATEGORY_ADDON, BookingCharge::CATEGORY_DAMAGE, BookingCharge::CATEGORY_OTHER], true)) {
            $category = BookingCharge::CATEGORY_OTHER;
        }

        $evidencePath = $evidence ? $this->storage->storeIn($evidence, 'damages') : null;

        try {
            $result = DB::transaction(function () use ($booking, $data, $category, $evidencePath, $adminId): array {
                $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

                if ($locked->booking_status === Booking::STATUS_CANCELLED) {
                    throw ValidationException::withMessages([
                        'booking' => 'ไม่สามารถเพิ่มค่าใช้จ่ายในใบจองที่ยกเลิกแล้วได้',
                    ]);
                }

                if ($locked->booking_status === Booking::STATUS_CHECKED_OUT && $category !== BookingCharge::CATEGORY_DAMAGE) {
                    throw ValidationException::withMessages([
                        'category' => 'ใบจองเช็กเอาต์แล้ว สามารถเพิ่มได้เฉพาะรายการค่าเสียหายหลังเข้าพัก (Damage)',
                    ]);
                }

                $addonId = filled($data['addon_id'] ?? null) ? (int) $data['addon_id'] : null;
                $addon = $addonId ? Addon::query()->active()->find($addonId) : null;

                if ($addonId && ! $addon) {
                    throw ValidationException::withMessages([
                        'addon_id' => 'ไม่พบบริการเสริมที่เลือกหรือถูกปิดใช้งานแล้ว',
                    ]);
                }

                if ($addon) {
                    $qty = max(1, min((int) $addon->max_quantity, (int) ($data['quantity'] ?? 1)));
                    $unitPrice = isset($data['unit_price']) && $data['unit_price'] !== '' && is_numeric($data['unit_price'])
                        ? round((float) $data['unit_price'], 2)
                        : round((float) $addon->price, 2);
                    $nightsMultiplier = $addon->nightsMultiplier($locked->nights);
                    $totalPrice = $addon->calculateTotal($qty, $locked->nights, $unitPrice);
                    $title = $addon->name;
                } else {
                    $title = trim((string) ($data['title_snapshot'] ?? ''));
                    if ($title === '') {
                        throw ValidationException::withMessages([
                            'title_snapshot' => 'กรุณาระบุชื่อรายการค่าใช้จ่ายหรือค่าเสียหาย',
                        ]);
                    }
                    $unitPrice = isset($data['unit_price']) && is_numeric($data['unit_price']) ? round((float) $data['unit_price'], 2) : 0.0;
                    if ($unitPrice <= 0) {
                        throw ValidationException::withMessages([
                            'unit_price' => 'กรุณาระบุราคาต่อหน่วยมากกว่า 0 บาท',
                        ]);
                    }
                    $qty = max(1, (int) ($data['quantity'] ?? 1));
                    $nightsMultiplier = 1;
                    $totalPrice = round($unitPrice * $qty, 2);
                }

                $charge = BookingCharge::query()->create([
                    'booking_id' => $locked->id,
                    'addon_id' => $addon?->id,
                    'category' => $category,
                    'title_snapshot' => $title,
                    'unit_price' => $unitPrice,
                    'quantity' => $qty,
                    'nights_multiplier' => $nightsMultiplier,
                    'total_price' => $totalPrice,
                    'note' => filled($data['note'] ?? null) ? trim((string) $data['note']) : null,
                    'evidence_path' => $evidencePath,
                    'created_by' => $adminId,
                ]);

                $this->recalculateBookingTotals($locked);

                BookingLog::query()->create([
                    'booking_id' => $locked->id,
                    'admin_id' => $adminId,
                    'action' => $category === BookingCharge::CATEGORY_DAMAGE ? 'damage_recorded' : 'charge_added',
                    'new_status' => $locked->paymentStatusLabel(),
                    'amount' => $totalPrice,
                    'note' => "{$title} (฿".number_format($totalPrice, 2).')',
                ]);

                if (! empty($data['notify_customer']) && $locked->line_user_id) {
                    $locked->loadMissing('lineUser');
                }

                return [
                    'charge' => $charge,
                    'booking' => $locked,
                ];
            });
        } catch (\Throwable $e) {
            if ($evidencePath) {
                $this->storage->delete($evidencePath);
            }
            throw $e;
        }

        if (! empty($data['notify_customer']) && $result['booking']->line_user_id) {
            $this->notifier->notifyChargeAdded($result['booking'], $result['charge']);
        }

        return $result['charge'];
    }

    /**
     * ลบรายการค่าบริการเสริมหรือค่าเสียหายออกจากใบจอง (Soft Delete + คำนวณบิลใหม่)
     */
    public function removeCharge(Booking $booking, BookingCharge $charge, ?int $adminId): Booking
    {
        return DB::transaction(function () use ($booking, $charge, $adminId): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ((int) $charge->booking_id !== (int) $locked->id) {
                throw ValidationException::withMessages([
                    'charge' => 'ไม่พบรายการค่าใช้จ่ายนี้ในใบจอง',
                ]);
            }

            if ($locked->booking_status === Booking::STATUS_CANCELLED) {
                throw ValidationException::withMessages([
                    'booking' => 'ไม่สามารถแก้ไขรายการในใบจองที่ยกเลิกแล้วได้',
                ]);
            }

            if ($locked->booking_status === Booking::STATUS_CHECKED_OUT && $charge->category !== BookingCharge::CATEGORY_DAMAGE) {
                throw ValidationException::withMessages([
                    'charge' => 'ใบจองเช็กเอาต์แล้ว สามารถลบปรับได้เฉพาะรายการค่าเสียหาย',
                ]);
            }

            $title = $charge->title_snapshot;
            $amount = (float) $charge->total_price;
            $charge->delete();

            $this->recalculateBookingTotals($locked);

            BookingLog::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $adminId,
                'action' => 'charge_removed',
                'new_status' => $locked->paymentStatusLabel(),
                'amount' => $amount,
                'note' => "ลบรายการ {$title} (-฿".number_format($amount, 2).')',
            ]);

            return $locked;
        });
    }

    /**
     * คำนวณ extras_amount, total_amount และ payment_status ใหม่ทั้งหมดจากรายการค่าใช้จ่ายจริงใน DB
     */
    public function recalculateBookingTotals(Booking $locked): void
    {
        $extrasAmount = round((float) $locked->charges()->sum('total_price'), 2);
        $newTotal = round(max(0.0, (float) $locked->subtotal + $extrasAmount - (float) $locked->discount_amount), 2);

        $locked->update([
            'extras_amount' => $extrasAmount,
            'total_amount' => $newTotal,
        ]);

        $this->paymentService->recalculateBookingLedger($locked);
    }

    /**
     * เตรียมรายการ Add-ons เริ่มต้นตอนสร้างใบจอง (คิดราคาจากแค็ตตาล็อก DB เสมอ)
     *
     * @param  array<int, array<string, mixed>>  $rawAddons
     * @return array<int, array<string, mixed>>
     */
    private function prepareInitialAddonCharges(array $rawAddons, int $nights, ?int $adminId): array
    {
        $requested = collect($rawAddons)
            ->filter(fn ($row) => is_array($row) && ! empty($row['addon_id']) && (int) ($row['quantity'] ?? 1) > 0)
            ->groupBy(fn ($row) => (int) $row['addon_id'])
            ->map(fn ($rows, $addonId) => [
                'addon_id' => (int) $addonId,
                'quantity' => (int) $rows->sum(fn ($r) => (int) ($r['quantity'] ?? 1)),
            ]);

        if ($requested->isEmpty()) {
            return [];
        }

        $catalog = Addon::query()
            ->active()
            ->whereIn('id', $requested->keys()->all())
            ->get()
            ->keyBy('id');

        $prepared = [];
        foreach ($requested as $item) {
            /** @var Addon|null $addon */
            $addon = $catalog->get($item['addon_id']);
            if (! $addon) {
                throw ValidationException::withMessages([
                    'addons' => 'พบบริการเสริมที่ปิดใช้งานหรือไม่ถูกต้อง กรุณาเลือกใหม่อีกครั้ง',
                ]);
            }

            $qty = max(1, min((int) $addon->max_quantity, (int) $item['quantity']));
            $nightsMult = $addon->nightsMultiplier($nights);
            $unitPrice = round((float) $addon->price, 2);

            $prepared[] = [
                'addon_id' => $addon->id,
                'category' => BookingCharge::CATEGORY_ADDON,
                'title_snapshot' => $addon->name,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'nights_multiplier' => $nightsMult,
                'total_price' => $addon->calculateTotal($qty, $nights, $unitPrice),
                'created_by' => $adminId,
            ];
        }

        return $prepared;
    }

    /**
     * บล็อกช่วงวันปิดซ่อมบำรุงสำหรับเลขห้อง (กันไม่ให้จองซ้อนกับวันซ่อม)
     *
     * @param  array<string, mixed>  $data
     */
    public function createRoomBlock(array $data, ?int $adminId): RoomBlock
    {
        $start = Carbon::parse($data['start_date'])->toDateString();
        $end = Carbon::parse($data['end_date'])->toDateString();

        return DB::transaction(function () use ($data, $start, $end, $adminId): RoomBlock {
            $unit = RoomUnit::query()->whereKey((int) $data['room_unit_id'])->lockForUpdate()->firstOrFail();

            $hasBooking = Booking::query()
                ->where('room_unit_id', $unit->id)
                ->holdingRoom()
                ->whereDate('check_in_date', '<', $end)
                ->whereDate('check_out_date', '>', $start)
                ->exists();

            if ($hasBooking) {
                throw ValidationException::withMessages([
                    'room_unit_id' => "ห้อง {$unit->room_number} มีใบจองค้างอยู่ในช่วงวันที่นี้ กรุณาย้ายเลขห้องลูกค้าก่อนปิดซ่อม",
                ]);
            }

            return RoomBlock::query()->create([
                'room_unit_id' => $unit->id,
                'start_date' => $start,
                'end_date' => $end,
                'reason' => filled($data['reason'] ?? null) ? trim((string) $data['reason']) : 'ปิดซ่อมบำรุง',
                'created_by' => $adminId,
            ]);
        });
    }

    /**
     * ปล่อยห้องอัตโนมัติสำหรับใบจองสถานะรอยืนยันที่เกิน expires_at และยังไม่มียอดชำระ/สลิปรอตรวจ
     */
    public function expireOverduePendingBookings(): int
    {
        $candidateIds = Booking::query()
            ->where('booking_status', Booking::STATUS_PENDING)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->where('paid_amount', '<=', 0)
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', BookingPayment::STATUS_PENDING_REVIEW))
            ->pluck('id');

        $expiredCount = 0;

        foreach ($candidateIds as $bookingId) {
            $expiredBooking = DB::transaction(function () use ($bookingId): ?Booking {
                $locked = Booking::query()->with(['roomUnit', 'lineUser'])->whereKey($bookingId)->lockForUpdate()->first();
                if (! $locked || $locked->booking_status !== Booking::STATUS_PENDING) {
                    return null;
                }
                if ($locked->expires_at === null || $locked->expires_at->gt(now()) || (float) $locked->paid_amount > 0) {
                    return null;
                }
                if ($locked->payments()->where('status', BookingPayment::STATUS_PENDING_REVIEW)->exists()) {
                    return null;
                }

                $locked->update([
                    'booking_status' => Booking::STATUS_CANCELLED,
                    'cancel_reason' => 'หมดเวลาชำระเงินอัตโนมัติ (เกินกำหนดถือสิทธิ์ห้อง)',
                    'expires_at' => null,
                ]);

                BookingLog::query()->create([
                    'booking_id' => $locked->id,
                    'action' => 'auto_expired',
                    'old_status' => 'รอยืนยัน',
                    'new_status' => 'ยกเลิก',
                    'note' => 'ระบบปล่อยห้องอัตโนมัติเนื่องจากเกินกำหนด expires_at',
                ]);

                $unitNo = $locked->roomUnit?->room_number ?? '-';
                AdminNotification::query()->create([
                    'type' => 'booking_expired',
                    'booking_id' => $locked->id,
                    'title' => "หมดเวลาปล่อยห้อง: {$locked->room_name_snapshot} — ห้อง {$unitNo}",
                    'message' => "{$locked->booking_code} · {$locked->customer_name} ถูกยกเลิกคืนห้องว่างอัตโนมัติ",
                    'is_read' => false,
                ]);

                return $locked;
            });

            if ($expiredBooking) {
                $expiredCount++;
                $this->notifier->notifyAutoExpired($expiredBooking);
            }
        }

        return $expiredCount;
    }

    /**
     * ปล่อยห้องหมดเวลาชำระเงินอัตโนมัติแบบจำกัดความถี่ (ทำงานอย่างมาก 1 ครั้งต่อ $cooldownSeconds วินาที)
     */
    public function releaseExpiredHoldsThrottled(int $cooldownSeconds = 60): int
    {
        if ($cooldownSeconds > 0 && ! Cache::add('booking_expire_holds_tick', 1, now()->addSeconds($cooldownSeconds))) {
            return 0;
        }

        return $this->expireOverduePendingBookings();
    }

    private function generateUniqueCode(): string
    {
        $prefix = 'AC-'.now()->format('Ym').'-';
        $latest = Booking::withTrashed()
            ->where('booking_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('booking_code');

        $nextSeq = 1;
        if (is_string($latest) && preg_match('/(\d+)$/', $latest, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }

        do {
            $code = $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
            $exists = Booking::withTrashed()->where('booking_code', $code)->exists();
            $nextSeq++;
        } while ($exists);

        return $code;
    }
}
