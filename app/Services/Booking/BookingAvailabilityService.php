<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomBlock;
use App\Models\RoomUnit;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingAvailabilityService
{
    /**
     * ตรวจว่าเลขห้อง (room_unit_id) ว่างจริงในช่วง [checkIn, checkOut) หรือไม่
     * สูตรมาตรฐานโรงแรม: existing.check_in < new_check_out AND existing.check_out > new_check_in
     */
    public function isUnitAvailable(
        int $roomUnitId,
        string $checkIn,
        string $checkOut,
        ?int $ignoreBookingId = null,
    ): bool {
        $isAvailable = RoomUnit::query()
            ->where('id', $roomUnitId)
            ->where('status', RoomUnit::STATUS_AVAILABLE)
            ->exists();

        if (! $isAvailable) {
            return false;
        }

        $hasOverlapBooking = Booking::query()
            ->where('room_unit_id', $roomUnitId)
            ->holdingRoom()
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->whereDate('check_in_date', '<', $checkOut)
            ->whereDate('check_out_date', '>', $checkIn)
            ->exists();

        if ($hasOverlapBooking) {
            return false;
        }

        $hasOverlapBlock = RoomBlock::query()
            ->where('room_unit_id', $roomUnitId)
            ->whereDate('start_date', '<', $checkOut)
            ->whereDate('end_date', '>', $checkIn)
            ->exists();

        return ! $hasOverlapBlock;
    }

    /**
     * ค้นหาและ Lock เลขห้องว่างห้องแรกของประเภทห้องที่ระบุ (เรียกภายใน DB::transaction)
     */
    public function lockFirstAvailableUnit(int $roomId, string $checkIn, string $checkOut): ?RoomUnit
    {
        $units = RoomUnit::query()
            ->where('room_id', $roomId)
            ->available()
            ->orderBy('room_number')
            ->lockForUpdate()
            ->get();

        if ($units->isEmpty()) {
            return null;
        }

        $busy = $this->findUnavailableUnitIds($units->pluck('id')->all(), $checkIn, $checkOut);

        return $units->first(fn (RoomUnit $unit) => ! isset($busy[$unit->id]));
    }

    /**
     * ค้นหารายการ unit_id ที่มีใบจอง Active หรือวันปิดซ่อมทับซ้อนในช่วง [checkIn, checkOut) ด้วย Batch Query 2 ครั้ง
     *
     * @param  array<int, int>  $unitIds
     * @return array<int, true>
     */
    public function findUnavailableUnitIds(
        array $unitIds,
        string $checkIn,
        string $checkOut,
        ?int $ignoreBookingId = null,
    ): array {
        if ($unitIds === []) {
            return [];
        }

        $bookedIds = Booking::query()
            ->whereIn('room_unit_id', $unitIds)
            ->holdingRoom()
            ->when($ignoreBookingId, fn ($q) => $q->where('id', '!=', $ignoreBookingId))
            ->whereDate('check_in_date', '<', $checkOut)
            ->whereDate('check_out_date', '>', $checkIn)
            ->distinct()
            ->pluck('room_unit_id')
            ->all();

        $blockedIds = RoomBlock::query()
            ->whereIn('room_unit_id', $unitIds)
            ->whereDate('start_date', '<', $checkOut)
            ->whereDate('end_date', '>', $checkIn)
            ->distinct()
            ->pluck('room_unit_id')
            ->all();

        $busy = [];
        foreach (array_merge($bookedIds, $blockedIds) as $id) {
            $busy[(int) $id] = true;
        }

        return $busy;
    }

    /**
     * คืนรายการเลขห้องที่ว่างจริงสำหรับประเภทห้องในช่วงวันที่กำหนด (Batch Query)
     *
     * @return Collection<int, RoomUnit>
     */
    public function availableUnitsForRoom(int $roomId, string $checkIn, string $checkOut, ?int $ignoreBookingId = null): Collection
    {
        $units = RoomUnit::query()
            ->where('room_id', $roomId)
            ->available()
            ->orderBy('room_number')
            ->get();

        $busy = $this->findUnavailableUnitIds($units->pluck('id')->all(), $checkIn, $checkOut, $ignoreBookingId);

        return $units
            ->reject(fn (RoomUnit $unit) => isset($busy[$unit->id]))
            ->values();
    }

    /**
     * คืนรายการเลขห้องที่สามารถย้ายเข้าได้สำหรับใบจอง (เรียงประเภทห้องเดิมขึ้นก่อนด้วย Batch Query)
     *
     * @return Collection<int, array{id: int, room_id: int, room_number: string, room_name: string, price_per_night: float, is_same_room_type: bool, is_current: bool}>
     */
    public function availableMovableUnits(Booking $booking): Collection
    {
        $units = RoomUnit::query()
            ->select(['id', 'room_id', 'room_number'])
            ->with('room:id,name,price_per_night')
            ->available()
            ->orderBy('room_number')
            ->get();

        $busy = $this->findUnavailableUnitIds(
            $units->pluck('id')->all(),
            $booking->check_in_date->toDateString(),
            $booking->check_out_date->toDateString(),
            $booking->id
        );

        return $units
            ->filter(fn (RoomUnit $u) => $u->id === $booking->room_unit_id || ! isset($busy[$u->id]))
            ->map(fn (RoomUnit $u) => [
                'id' => $u->id,
                'room_id' => $u->room_id,
                'room_number' => $u->room_number,
                'room_name' => $u->room?->name ?? '',
                'price_per_night' => (float) ($u->room?->price_per_night ?? 0),
                'is_same_room_type' => $u->room_id === $booking->room_id,
                'is_current' => $u->id === $booking->room_unit_id,
            ])
            ->sortByDesc('is_same_room_type')
            ->values();
    }

    /**
     * สร้างข้อมูลตารางปฏิทินรายเลขห้อง (001, 002...) สำหรับหน้าหลังบ้าน
     *
     * @return array{days: list<array{date: string, day: string, weekday: string, is_today: bool}>, groups: list<array<string, mixed>>}
     */
    public function buildCalendarGrid(Carbon $startDate, int $numDays = 14): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = $start->copy()->addDays($numDays);
        $todayStr = now()->toDateString();

        $days = [];
        for ($i = 0; $i < $numDays; $i++) {
            $d = $start->copy()->addDays($i);
            $days[] = [
                'date' => $d->toDateString(),
                'day' => $d->format('d'),
                'month' => $d->format('M'),
                'weekday' => $d->locale('th')->isoFormat('dd'),
                'is_today' => $d->toDateString() === $todayStr,
            ];
        }

        $rooms = Room::query()
            ->select(['id', 'name', 'price_per_night', 'sort_order'])
            ->with(['units' => fn ($q) => $q->select(['id', 'room_id', 'room_number', 'floor', 'status'])])
            ->orderBy('sort_order')
            ->get();

        $bookings = Booking::query()
            ->select([
                'id', 'booking_code', 'room_unit_id', 'customer_name',
                'check_in_date', 'check_out_date', 'nights', 'booking_status',
            ])
            ->holdingRoom()
            ->whereDate('check_in_date', '<', $end->toDateString())
            ->whereDate('check_out_date', '>', $start->toDateString())
            ->get()
            ->groupBy('room_unit_id');

        $blocks = RoomBlock::query()
            ->select(['id', 'room_unit_id', 'start_date', 'end_date', 'reason'])
            ->whereDate('start_date', '<', $end->toDateString())
            ->whereDate('end_date', '>', $start->toDateString())
            ->get()
            ->groupBy('room_unit_id');

        $groups = [];
        foreach ($rooms as $room) {
            $unitRows = [];
            foreach ($room->units as $unit) {
                $unitBookings = $bookings->get($unit->id, collect())
                    ->map(fn (Booking $b) => [
                        'start' => $b->check_in_date->toDateString(),
                        'end' => $b->check_out_date->toDateString(),
                        'model' => $b,
                    ]);
                $unitBlocks = $blocks->get($unit->id, collect())
                    ->map(fn (RoomBlock $bl) => [
                        'start' => $bl->start_date->toDateString(),
                        'end' => $bl->end_date->toDateString(),
                        'model' => $bl,
                    ]);
                $cells = [];

                foreach ($days as $dayInfo) {
                    $dateStr = $dayInfo['date'];
                    $matchedBooking = $unitBookings->first(fn (array $row) => $row['start'] <= $dateStr && $row['end'] > $dateStr)['model'] ?? null;
                    $matchedBlock = $unitBlocks->first(fn (array $row) => $row['start'] <= $dateStr && $row['end'] > $dateStr)['model'] ?? null;

                    if ($matchedBooking) {
                        $cells[] = [
                            'state' => 'booked',
                            'booking_id' => $matchedBooking->id,
                            'booking_code' => $matchedBooking->booking_code,
                            'label' => $matchedBooking->customer_name,
                            'nights' => $matchedBooking->nights,
                            'booking_status' => $matchedBooking->booking_status,
                            'span' => 1,
                        ];
                    } elseif ($matchedBlock || $unit->status === RoomUnit::STATUS_MAINTENANCE) {
                        $cells[] = [
                            'state' => 'blocked',
                            'block_id' => $matchedBlock?->id,
                            'label' => $matchedBlock?->reason ?: 'ปิดซ่อมบำรุง',
                            'span' => 1,
                        ];
                    } else {
                        $cells[] = ['state' => 'available', 'date' => $dateStr, 'span' => 1];
                    }
                }

                // รวมวันเข้าพักต่อเนื่องของใบจองเดียวกัน (หรือวันปิดซ่อมเดียวกัน) เป็นแท่งเดียวด้วย colspan
                $mergedCells = [];
                foreach ($cells as $cell) {
                    $prevIdx = count($mergedCells) - 1;
                    if ($prevIdx >= 0) {
                        $prev = $mergedCells[$prevIdx];
                        $sameBooking = $cell['state'] === 'booked'
                            && $prev['state'] === 'booked'
                            && $cell['booking_id'] === $prev['booking_id'];
                        $sameBlock = $cell['state'] === 'blocked'
                            && $prev['state'] === 'blocked'
                            && ($cell['block_id'] ?? null) === ($prev['block_id'] ?? null);

                        if ($sameBooking || $sameBlock) {
                            $mergedCells[$prevIdx]['span']++;

                            continue;
                        }
                    }

                    $mergedCells[] = $cell;
                }

                $unitRows[] = [
                    'id' => $unit->id,
                    'room_number' => $unit->room_number,
                    'floor' => $unit->floor,
                    'status' => $unit->status,
                    'cells' => $mergedCells,
                ];
            }

            $groups[] = [
                'room_id' => $room->id,
                'room_name' => $room->name,
                'price_per_night' => (float) $room->price_per_night,
                'units' => $unitRows,
            ];
        }

        return [
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'days' => $days,
            'groups' => $groups,
        ];
    }

    /**
     * คืนข้อมูลการ์ดรายเลขห้อง (001, 002...) พร้อมสถานะช่วงวันที่เลือกและรายการวันที่ถูกจองล่วงหน้า (Batch Query)
     *
     * @return array<string, mixed>
     */
    public function buildRoomCardsData(string $checkIn, string $checkOut, ?int $roomFilterId = null): array
    {
        $todayStr = now()->toDateString();
        $checkInCarbon = Carbon::parse($checkIn)->startOfDay();
        $checkOutCarbon = Carbon::parse($checkOut)->startOfDay();
        if ($checkOutCarbon->lte($checkInCarbon)) {
            $checkOutCarbon = $checkInCarbon->copy()->addDay();
        }
        $checkInStr = $checkInCarbon->toDateString();
        $checkOutStr = $checkOutCarbon->toDateString();

        $roomsList = Room::query()
            ->select(['id', 'name', 'sort_order'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Room $r) => ['id' => $r->id, 'name' => $r->name])
            ->values()
            ->all();

        $rooms = Room::query()
            ->select(['id', 'name', 'price_per_night', 'max_guests', 'bed_type', 'size_sqm', 'image_url', 'sort_order'])
            ->when($roomFilterId !== null, fn ($q) => $q->where('id', $roomFilterId))
            ->with(['units' => fn ($q) => $q
                ->select(['id', 'room_id', 'room_number', 'floor', 'status'])
                ->orderBy('room_number'),
            ])
            ->orderBy('sort_order')
            ->get();

        $targetUnitIds = $rooms->flatMap(fn (Room $r) => $r->units->pluck('id'))->all();
        $minDate = min($todayStr, $checkInStr);

        $bookingsByUnit = $targetUnitIds === []
            ? collect()
            : Booking::query()
                ->select([
                    'id', 'booking_code', 'room_unit_id', 'customer_name',
                    'check_in_date', 'check_out_date', 'nights', 'booking_status',
                ])
                ->whereIn('room_unit_id', $targetUnitIds)
                ->holdingRoom()
                ->whereDate('check_out_date', '>', $minDate)
                ->orderBy('check_in_date')
                ->get()
                ->groupBy('room_unit_id');

        $blocksByUnit = $targetUnitIds === []
            ? collect()
            : RoomBlock::query()
                ->select(['id', 'room_unit_id', 'start_date', 'end_date', 'reason'])
                ->whereIn('room_unit_id', $targetUnitIds)
                ->whereDate('end_date', '>', $minDate)
                ->orderBy('start_date')
                ->get()
                ->groupBy('room_unit_id');

        $cards = [];
        $availableCount = 0;

        foreach ($rooms as $room) {
            foreach ($room->units as $unit) {
                $unitBookings = $bookingsByUnit->get($unit->id, collect());
                $unitBlocks = $blocksByUnit->get($unit->id, collect());

                $overlapBooking = $unitBookings->first(
                    fn (Booking $b) => $b->check_in_date->toDateString() < $checkOutStr
                        && $b->check_out_date->toDateString() > $checkInStr
                );
                $overlapBlock = $unitBlocks->first(
                    fn (RoomBlock $bl) => $bl->start_date->toDateString() < $checkOutStr
                        && $bl->end_date->toDateString() > $checkInStr
                );

                if ($unit->status === RoomUnit::STATUS_MAINTENANCE) {
                    $rangeState = 'maintenance';
                } elseif ($overlapBooking) {
                    $rangeState = 'booked';
                } elseif ($overlapBlock) {
                    $rangeState = 'blocked';
                } else {
                    $rangeState = 'available';
                    $availableCount++;
                }

                // รวมช่วงวันที่มีคนพัก / ปิดซ่อม ที่ยังไม่หมดอายุ
                $upcomingStays = collect();
                foreach ($unitBookings->take(4) as $b) {
                    $upcomingStays->push([
                        'type' => 'booking',
                        'booking_id' => $b->id,
                        'booking_code' => $b->booking_code,
                        'sort_date' => $b->check_in_date->toDateString(),
                        'dates_label' => $b->check_in_date->format('d/m').'–'.$b->check_out_date->format('d/m/Y'),
                        'nights' => $b->nights,
                        'label' => $b->customer_name,
                        'status_label' => $b->bookingStatusLabel(),
                    ]);
                }
                foreach ($unitBlocks->take(2) as $bl) {
                    $lastBlockedNight = $bl->end_date->copy()->subDay();
                    $blockLabelDates = $lastBlockedNight->gt($bl->start_date)
                        ? $bl->start_date->format('d/m').'–'.$lastBlockedNight->format('d/m/Y')
                        : $bl->start_date->format('d/m/Y');

                    $upcomingStays->push([
                        'type' => 'block',
                        'block_id' => $bl->id,
                        'sort_date' => $bl->start_date->toDateString(),
                        'dates_label' => $blockLabelDates,
                        'nights' => (int) $bl->start_date->diffInDays($bl->end_date),
                        'label' => $bl->reason ?: 'ปิดซ่อมบำรุง',
                        'status_label' => 'ปิดซ่อม',
                    ]);
                }
                $sortedStays = $upcomingStays->sortBy('sort_date')->take(3)->values()->all();

                // หาวันว่างถัดไปที่เริ่มเข้าพักได้ (ตรวจสูงสุด 365 วันข้างหน้า เพื่อรองรับห้องที่ขายดีเต็มยาว 100+ วัน)
                $nextAvailable = $unit->status === RoomUnit::STATUS_AVAILABLE
                    ? $this->findNextFreeDate($checkInCarbon, $unitBookings, $unitBlocks, 365)
                    : null;

                $cards[] = [
                    'id' => $unit->id,
                    'room_id' => $room->id,
                    'room_name' => $room->name,
                    'room_number' => $unit->room_number,
                    'floor' => $unit->floor ?: '-',
                    'unit_status' => (int) $unit->status,
                    'image_url' => $room->image_url ?: '/images/hero/hero.jpg',
                    'price_per_night' => (float) $room->price_per_night,
                    'max_guests' => (int) $room->max_guests,
                    'bed_type' => $room->bed_type ?: '-',
                    'size_sqm' => $room->size_sqm,
                    'range_state' => $rangeState,
                    'current_booking' => $overlapBooking ? [
                        'id' => $overlapBooking->id,
                        'booking_code' => $overlapBooking->booking_code,
                        'customer_name' => $overlapBooking->customer_name,
                        'dates_label' => $overlapBooking->check_in_date->format('d/m').'–'.$overlapBooking->check_out_date->format('d/m'),
                        'status_label' => $overlapBooking->bookingStatusLabel(),
                    ] : null,
                    'upcoming_stays' => $sortedStays,
                    'total_upcoming_count' => $unitBookings->count() + $unitBlocks->count(),
                    'next_available_date' => $nextAvailable,
                    'toggle_url' => route('admin.room-units.toggle', $unit),
                ];
            }
        }

        return [
            'check_in' => $checkInStr,
            'check_out' => $checkOutStr,
            'room_id' => $roomFilterId,
            'rooms_list' => $roomsList,
            'total_units' => count($cards),
            'available_units' => $availableCount,
            'cards' => $cards,
        ];
    }

    /**
     * สรุปสถานะห้องว่างจริงแบบ Batch Query ต่อประเภทห้องสำหรับช่วงวันที่ระบุ (ใช้ใน LINE OA Carousel และ LINE LIFF)
     *
     * @param  Collection<int, Room>  $rooms
     * @return array<int, array{total_units: int, active_units: int, available_units: int, state: string}>
     */
    public function roomStatusesForDates(Collection $rooms, string $checkIn, string $checkOut): array
    {
        $roomIds = $rooms->pluck('id')->all();
        if ($roomIds === []) {
            return [];
        }

        $unitsByRoom = RoomUnit::query()
            ->select(['id', 'room_id', 'status'])
            ->whereIn('room_id', $roomIds)
            ->get()
            ->groupBy('room_id');

        $allActiveUnitIds = $unitsByRoom
            ->flatten(1)
            ->where('status', RoomUnit::STATUS_AVAILABLE)
            ->pluck('id')
            ->all();

        $busyIds = $this->findUnavailableUnitIds($allActiveUnitIds, $checkIn, $checkOut);

        $result = [];
        foreach ($rooms as $room) {
            $units = $unitsByRoom->get($room->id, collect());
            $totalUnits = $units->count();
            $activeUnits = $units->where('status', RoomUnit::STATUS_AVAILABLE);
            $activeCount = $activeUnits->count();
            $availableCount = $activeUnits->reject(fn (RoomUnit $u) => isset($busyIds[$u->id]))->count();

            $state = match (true) {
                $totalUnits > 0 && $activeCount === 0 => 'maintenance',
                $totalUnits > 0 && $availableCount === 0 => 'full',
                $totalUnits > 0 => 'available',
                default => 'unconfigured',
            };

            $result[$room->id] = [
                'total_units' => $totalUnits,
                'active_units' => $activeCount,
                'available_units' => $availableCount,
                'state' => $state,
            ];
        }

        return $result;
    }

    private function findNextFreeDate(Carbon $from, Collection $bookings, Collection $blocks, int $maxDays = 365): ?string
    {
        $intervals = [];
        foreach ($bookings as $b) {
            $intervals[] = [$b->check_in_date->toDateString(), $b->check_out_date->toDateString()];
        }
        foreach ($blocks as $bl) {
            $intervals[] = [$bl->start_date->toDateString(), $bl->end_date->toDateString()];
        }

        $startStr = $from->toDateString();
        $limitStr = $from->copy()->startOfDay()->addDays($maxDays)->toDateString();
        $cursor = $startStr;

        while ($cursor < $limitStr) {
            $maxEnd = null;
            foreach ($intervals as [$s, $e]) {
                if ($s <= $cursor && $e > $cursor) {
                    if ($maxEnd === null || $e > $maxEnd) {
                        $maxEnd = $e;
                    }
                }
            }

            if ($maxEnd === null) {
                return $cursor;
            }

            $cursor = $maxEnd;
        }

        return null;
    }

    /**
     * คืนข้อมูลปฏิทินรายเดือนของเลขห้องเดี่ยว (ว่าง / ติดจอง / ปิดซ่อม) สำหรับแสดงใน Modal
     *
     * @return array<string, mixed>
     */
    public function buildUnitMonthCalendar(RoomUnit $unit, ?string $monthYm = null): array
    {
        $unit->loadMissing('room:id,name,price_per_night');

        $monthStart = $monthYm && preg_match('/^\d{4}-\d{2}$/', $monthYm)
            ? Carbon::createFromFormat('Y-m-d', $monthYm.'-01')->startOfDay()
            : now()->startOfMonth();
        $monthEnd = $monthStart->copy()->addMonth();
        $startStr = $monthStart->toDateString();
        $endStr = $monthEnd->toDateString();
        $todayStr = now()->toDateString();

        $bookings = Booking::query()
            ->select(['id', 'booking_code', 'customer_name', 'check_in_date', 'check_out_date'])
            ->where('room_unit_id', $unit->id)
            ->holdingRoom()
            ->whereDate('check_in_date', '<', $endStr)
            ->whereDate('check_out_date', '>', $startStr)
            ->orderBy('check_in_date')
            ->get()
            ->map(fn (Booking $b) => [
                'start' => $b->check_in_date->toDateString(),
                'end' => $b->check_out_date->toDateString(),
                'model' => $b,
            ]);

        $blocks = RoomBlock::query()
            ->select(['start_date', 'end_date', 'reason'])
            ->where('room_unit_id', $unit->id)
            ->whereDate('start_date', '<', $endStr)
            ->whereDate('end_date', '>', $startStr)
            ->get()
            ->map(fn (RoomBlock $bl) => [
                'start' => $bl->start_date->toDateString(),
                'end' => $bl->end_date->toDateString(),
                'model' => $bl,
            ]);

        $days = [];
        $cursor = $monthStart->copy();
        while ($cursor->lt($monthEnd)) {
            $d = $cursor->toDateString();
            $matchedBooking = $bookings->first(fn (array $row) => $row['start'] <= $d && $row['end'] > $d)['model'] ?? null;
            $matchedBlock = $blocks->first(fn (array $row) => $row['start'] <= $d && $row['end'] > $d)['model'] ?? null;

            if ($matchedBooking) {
                $days[] = [
                    'date' => $d,
                    'day' => (int) $cursor->format('j'),
                    'is_today' => $d === $todayStr,
                    'is_past' => $d < $todayStr,
                    'state' => 'booked',
                    'booking_id' => $matchedBooking->id,
                    'label' => $matchedBooking->customer_name,
                    'code' => $matchedBooking->booking_code,
                ];
            } elseif ($matchedBlock || $unit->status === RoomUnit::STATUS_MAINTENANCE) {
                $days[] = [
                    'date' => $d,
                    'day' => (int) $cursor->format('j'),
                    'is_today' => $d === $todayStr,
                    'is_past' => $d < $todayStr,
                    'state' => $matchedBlock ? 'blocked' : 'maintenance',
                    'booking_id' => null,
                    'label' => $matchedBlock?->reason ?: 'ปิดซ่อมบำรุง',
                    'code' => null,
                ];
            } else {
                $days[] = [
                    'date' => $d,
                    'day' => (int) $cursor->format('j'),
                    'is_today' => $d === $todayStr,
                    'is_past' => $d < $todayStr,
                    'state' => 'available',
                    'booking_id' => null,
                    'label' => 'ว่าง',
                    'code' => null,
                ];
            }

            $cursor->addDay();
        }

        return [
            'unit_id' => $unit->id,
            'room_id' => $unit->room_id,
            'room_name' => $unit->room?->name ?? '',
            'room_number' => $unit->room_number,
            'floor' => $unit->floor ?: '-',
            'unit_status' => (int) $unit->status,
            'price_per_night' => (float) ($unit->room?->price_per_night ?? 0),
            'month' => $monthStart->format('Y-m'),
            'month_label' => $monthStart->locale('th')->translatedFormat('F Y'),
            'prev_month' => $monthStart->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthStart->copy()->addMonth()->format('Y-m'),
            'leading_blanks' => $monthStart->dayOfWeekIso - 1,
            'days' => $days,
        ];
    }
}
