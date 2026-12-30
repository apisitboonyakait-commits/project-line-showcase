<?php

namespace App\Services\Booking;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\Room;
use App\Models\RoomUnit;
use App\Services\Seo\SeoReport;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class BookingReportService
{
    private const THAI_MONTHS = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
    ];

    private const MAX_CUSTOM_DAYS = 366;

    /**
     * คำนวณ KPI 4 ช่องสำหรับหน้าจัดการการจอง (กรองสลิปรอตรวจไม่ให้นับใบจองที่ยกเลิก/เช็กเอาต์แล้ว)
     *
     * @return array{pending_bookings: int, pending_slips: int, checkins_today: int, net_revenue_month: float}
     */
    public function getBoardKpis(): array
    {
        $netRevenueMonth = round($this->sumNetRevenueBetween(now()->startOfMonth(), now()->endOfMonth()), 2);

        $pendingSlips = $this->countActivePendingSlips();

        $bookingStats = Booking::query()
            ->whereIn('booking_status', Booking::ACTIVE_HOLD_STATUSES)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN booking_status = ? THEN 1 ELSE 0 END), 0) as pending_bookings, '
                .'COALESCE(SUM(CASE WHEN DATE(check_in_date) = ? THEN 1 ELSE 0 END), 0) as checkins_today',
                [Booking::STATUS_PENDING, now()->toDateString()]
            )
            ->first();

        return [
            'pending_bookings' => (int) ($bookingStats->pending_bookings ?? 0),
            'pending_slips' => $pendingSlips,
            'checkins_today' => (int) ($bookingStats->checkins_today ?? 0),
            'net_revenue_month' => $netRevenueMonth,
        ];
    }

    /**
     * แปลงตัวกรองช่วงเวลาของ Dashboard (รองรับ today / 7d / 30d / yearly / custom)
     *
     * @param  array<string, mixed>  $filters
     * @return array{range: string, from: string, to: string, prev_from: string, prev_to: string, label: string}
     */
    public function resolveDashboardRange(array $filters, SeoReport $seoReport): array
    {
        $requested = (string) ($filters['range'] ?? '30d');
        $today = Carbon::today();

        if ($requested === 'yearly') {
            $from = $today->copy()->startOfYear();
            $to = $today->copy()->endOfYear();
            $prevFrom = $from->copy()->subYear();
            $prevTo = $to->copy()->subYear();

            return [
                'range' => 'yearly',
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'prev_from' => $prevFrom->toDateString(),
                'prev_to' => $prevTo->toDateString(),
                'label' => 'ปี '.$today->year,
            ];
        }

        $resolved = $seoReport->resolveRange(array_merge($filters, [
            'range' => in_array($requested, ['today', '7d', '30d', 'custom'], true) ? $requested : '30d',
        ]));

        // ป้องกันการกำหนด Custom Range ยาวเกิน 366 วัน (Slow Query / Memory Spike Guard)
        $fromCarbon = Carbon::parse($resolved['from']);
        $toCarbon = Carbon::parse($resolved['to']);
        if ($fromCarbon->diffInDays($toCarbon) > self::MAX_CUSTOM_DAYS) {
            $resolved['from'] = $toCarbon->copy()->subDays(self::MAX_CUSTOM_DAYS - 1)->toDateString();
        }

        $prev = $seoReport->previousRange($resolved['from'], $resolved['to']);

        $labels = [
            'today' => 'วันนี้ ('.$today->format('d/m/Y').')',
            '7d' => '7 วันล่าสุด',
            '30d' => '30 วันล่าสุด',
            'custom' => Carbon::parse($resolved['from'])->format('d M').' – '.Carbon::parse($resolved['to'])->format('d M Y'),
        ];

        return array_merge($resolved, $prev, [
            'from' => $resolved['from'],
            'to' => $resolved['to'],
            'prev_from' => $prev['from'],
            'prev_to' => $prev['to'],
            'label' => $labels[$resolved['range']] ?? '30 วันล่าสุด',
        ]);
    }

    /**
     * รวบรวมข้อมูล KPI, กราฟ Pixel-Block, สัดส่วนห้อง/ช่องทาง และรายการล่าสุดสำหรับ Dashboard
     *
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function getDashboardMetrics(array $filters, SeoReport $seoReport): array
    {
        $period = $this->resolveDashboardRange($filters, $seoReport);
        $fromStart = Carbon::parse($period['from'])->startOfDay();
        $toEnd = Carbon::parse($period['to'])->endOfDay();
        $prevStart = Carbon::parse($period['prev_from'])->startOfDay();
        $prevEnd = Carbon::parse($period['prev_to'])->endOfDay();

        // 1. SEO & Traffic Metrics (reuse SeoReport)
        $seoSummary = $seoReport->summary($period['from'], $period['to'], []);
        $seoDaily = $seoReport->dailyChart($period['from'], $period['to'], []);

        // 2. Payment Revenue (Approved in minus Refund out)
        $payments = BookingPayment::query()
            ->where('status', BookingPayment::STATUS_APPROVED)
            ->whereBetween('paid_at', [$fromStart, $toEnd])
            ->with(['booking:id,room_id,extras_amount,total_amount,source'])
            ->get(['id', 'booking_id', 'payment_type', 'amount', 'paid_at']);

        $prevNetRevenue = $this->sumNetRevenueBetween($prevStart, $prevEnd);
        $currentNetRevenue = $this->sumNetCollection($payments);

        // 3. Bookings & Occupancy
        $bookingsInPeriod = Booking::query()
            ->where('booking_status', '!=', Booking::STATUS_CANCELLED)
            ->whereBetween('created_at', [$fromStart, $toEnd])
            ->get(['id', 'room_id', 'source', 'total_amount', 'booking_status', 'created_at']);

        $prevBookingsCount = Booking::query()
            ->where('booking_status', '!=', Booking::STATUS_CANCELLED)
            ->whereBetween('created_at', [$prevStart, $prevEnd])
            ->count();

        $occupancy = $this->computeTodayOccupancy();
        $slipHealth = $this->computeSlipHealth($fromStart, $toEnd);
        $roomBreakdown = $this->buildRoomBreakdown($payments, $bookingsInPeriod);
        $channelBreakdown = $this->buildChannelBreakdown($seoDaily['points']);
        $buckets = $this->buildTrendBuckets($period, $payments, $bookingsInPeriod, $seoDaily['points']);

        // 4. Conversion Rate: % of unique visitors (or LINE clicks) resulting in valid bookings
        $uniqueVisitors = max(0, (int) ($seoSummary['total_unique'] ?? 0));
        $lineClicks = max(0, (int) ($seoSummary['total_line_clicks'] ?? 0));
        $bookingsCount = $bookingsInPeriod->count();
        $conversionRate = $uniqueVisitors > 0
            ? round(min(100.0, ($bookingsCount / $uniqueVisitors) * 100), 1)
            : ($lineClicks > 0 ? round(min(100.0, ($bookingsCount / $lineClicks) * 100), 1) : 0.0);

        $recentBookings = Booking::query()
            ->with([
                'room:id,name',
                'roomUnit:id,room_number',
                'lineUser:id,display_name',
            ])
            ->withCount(['payments as pending_slips_count' => fn ($q) => $q->where('status', BookingPayment::STATUS_PENDING_REVIEW)])
            ->orderByDesc('id')
            ->limit(10)
            ->get([
                'id', 'booking_code', 'room_id', 'room_unit_id', 'line_user_id',
                'customer_name', 'customer_phone', 'source', 'check_in_date',
                'check_out_date', 'nights', 'total_amount', 'paid_amount',
                'booking_status', 'payment_status', 'created_at',
            ]);

        return [
            'period' => $period,
            'kpis' => [
                'net_revenue' => [
                    'value' => round($currentNetRevenue, 2),
                    'delta' => $this->calcDelta($currentNetRevenue, $prevNetRevenue),
                    'sparkline' => $this->normalizeSparkline(array_column($buckets, 'net_revenue')),
                ],
                'total_bookings' => [
                    'value' => $bookingsCount,
                    'delta' => $this->calcDelta($bookingsCount, $prevBookingsCount),
                    'occupancy_rate' => $occupancy['rate'],
                    'occupied_units' => $occupancy['occupied'],
                    'total_units' => $occupancy['total'],
                    'checkins_today' => $occupancy['checkins_today'],
                    'sparkline' => $this->normalizeSparkline(array_column($buckets, 'bookings_total')),
                ],
                'traffic_line' => [
                    'views' => (int) ($seoSummary['total_views'] ?? 0),
                    'unique' => $uniqueVisitors,
                    'line_clicks' => $lineClicks,
                    'delta' => (float) ($seoSummary['views_delta'] ?? 0.0),
                    'sparkline' => $this->normalizeSparkline(array_column($buckets, 'views')),
                ],
                'conversion' => [
                    'rate' => $conversionRate,
                    'ctr_percent' => (float) ($seoSummary['ctr_percent'] ?? 0.0),
                    'pending_slips' => $slipHealth['pending_active'],
                    'pending_bookings' => $occupancy['pending_bookings'],
                    'maintenance_units' => $occupancy['maintenance'],
                    'sparkline' => $this->normalizeSparkline(array_column($buckets, 'line_clicks')),
                ],
            ],
            'trend' => $buckets,
            'breakdown' => [
                'rooms' => $roomBreakdown,
                'channels' => $channelBreakdown,
                'health' => [
                    ['label' => 'เข้าพักอยู่วันนี้', 'value' => $occupancy['occupied'], 'percent' => $occupancy['total'] > 0 ? round(($occupancy['occupied'] / $occupancy['total']) * 100, 1) : 0, 'hint' => $occupancy['occupied'].' ห้อง'],
                    ['label' => 'ห้องพร้อมเปิดขาย', 'value' => $occupancy['available'], 'percent' => $occupancy['total'] > 0 ? round(($occupancy['available'] / $occupancy['total']) * 100, 1) : 0, 'hint' => $occupancy['available'].' ห้อง'],
                    ['label' => 'ปิดซ่อมบำรุง', 'value' => $occupancy['maintenance'], 'percent' => $occupancy['total'] > 0 ? round(($occupancy['maintenance'] / $occupancy['total']) * 100, 1) : 0, 'hint' => $occupancy['maintenance'].' ห้อง'],
                    ['label' => 'สลิปอนุมัติ (ช่วงนี้)', 'value' => $slipHealth['approved'], 'percent' => $slipHealth['total'] > 0 ? round(($slipHealth['approved'] / $slipHealth['total']) * 100, 1) : 0, 'hint' => $slipHealth['approved'].' ใบ'],
                    ['label' => 'สลิปปฏิเสธ / ปลอม', 'value' => $slipHealth['rejected'], 'percent' => $slipHealth['total'] > 0 ? round(($slipHealth['rejected'] / $slipHealth['total']) * 100, 1) : 0, 'hint' => $slipHealth['rejected'].' ใบ'],
                ],
                'alerts' => [
                    'pending_slips' => $slipHealth['pending_active'],
                    'checkins_today' => $occupancy['checkins_today'],
                    'checkouts_today' => $occupancy['checkouts_today'],
                    'maintenance_units' => $occupancy['maintenance'],
                ],
            ],
            'recentBookings' => $recentBookings,
        ];
    }

    private function countActivePendingSlips(): int
    {
        return BookingPayment::query()
            ->where('status', BookingPayment::STATUS_PENDING_REVIEW)
            ->whereHas('booking', fn ($q) => $q->whereNotIn('booking_status', [
                Booking::STATUS_CANCELLED,
                Booking::STATUS_CHECKED_OUT,
            ]))
            ->count();
    }

    private function sumNetRevenueBetween(Carbon $from, Carbon $to): float
    {
        $row = BookingPayment::query()
            ->where('status', BookingPayment::STATUS_APPROVED)
            ->whereBetween('paid_at', [$from, $to])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN payment_type != ? THEN amount ELSE 0 END), 0) as approved_in, '
                .'COALESCE(SUM(CASE WHEN payment_type = ? THEN amount ELSE 0 END), 0) as approved_out',
                [BookingPayment::TYPE_REFUND, BookingPayment::TYPE_REFUND]
            )
            ->first();

        return max(0.0, (float) ($row->approved_in ?? 0) - (float) ($row->approved_out ?? 0));
    }

    /**
     * @param  Collection<int, BookingPayment>  $payments
     */
    private function sumNetCollection(Collection $payments): float
    {
        $net = 0.0;
        foreach ($payments as $p) {
            $amt = (float) $p->amount;
            $net += $p->payment_type === BookingPayment::TYPE_REFUND ? -$amt : $amt;
        }

        return max(0.0, $net);
    }

    /**
     * @return array{total: int, occupied: int, available: int, maintenance: int, rate: float, checkins_today: int, checkouts_today: int, pending_bookings: int}
     */
    private function computeTodayOccupancy(): array
    {
        $today = now()->toDateString();
        $totalUnits = RoomUnit::query()->count();
        $maintenanceUnits = RoomUnit::query()->where('status', RoomUnit::STATUS_MAINTENANCE)->count();

        $activeUnitIds = Booking::query()
            ->whereIn('booking_status', [Booking::STATUS_CONFIRMED, Booking::STATUS_CHECKED_IN])
            ->whereNotNull('room_unit_id')
            ->whereDate('check_in_date', '<=', $today)
            ->whereDate('check_out_date', '>', $today)
            ->distinct()
            ->pluck('room_unit_id')
            ->count();

        $checkedInCount = Booking::query()
            ->where('booking_status', Booking::STATUS_CHECKED_IN)
            ->whereNotNull('room_unit_id')
            ->distinct()
            ->pluck('room_unit_id')
            ->count();

        $occupied = max($activeUnitIds, $checkedInCount);
        $sellable = max(0, $totalUnits - $maintenanceUnits);
        $available = max(0, $sellable - $occupied);

        $todayStats = Booking::query()
            ->whereIn('booking_status', Booking::ACTIVE_HOLD_STATUSES)
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN booking_status = ? THEN 1 ELSE 0 END), 0) as pending_bookings, '
                .'COALESCE(SUM(CASE WHEN DATE(check_in_date) = ? THEN 1 ELSE 0 END), 0) as checkins_today, '
                .'COALESCE(SUM(CASE WHEN DATE(check_out_date) = ? AND booking_status = ? THEN 1 ELSE 0 END), 0) as checkouts_today',
                [Booking::STATUS_PENDING, $today, $today, Booking::STATUS_CHECKED_IN]
            )
            ->first();

        return [
            'total' => $totalUnits,
            'occupied' => $occupied,
            'available' => $available,
            'maintenance' => $maintenanceUnits,
            'rate' => $sellable > 0 ? round(min(100.0, ($occupied / $sellable) * 100), 1) : 0.0,
            'checkins_today' => (int) ($todayStats->checkins_today ?? 0),
            'checkouts_today' => (int) ($todayStats->checkouts_today ?? 0),
            'pending_bookings' => (int) ($todayStats->pending_bookings ?? 0),
        ];
    }

    /**
     * @return array{approved: int, rejected: int, pending_active: int, total: int}
     */
    private function computeSlipHealth(Carbon $fromStart, Carbon $toEnd): array
    {
        $row = BookingPayment::query()
            ->whereBetween('created_at', [$fromStart, $toEnd])
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as approved_count, '
                .'COALESCE(SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END), 0) as rejected_count',
                [
                    BookingPayment::STATUS_APPROVED,
                    BookingPayment::STATUS_REJECTED,
                    BookingPayment::STATUS_FAILED_PRECHECK,
                ]
            )
            ->first();

        $approved = (int) ($row->approved_count ?? 0);
        $rejected = (int) ($row->rejected_count ?? 0);
        $pending = $this->countActivePendingSlips();

        return [
            'approved' => $approved,
            'rejected' => $rejected,
            'pending_active' => $pending,
            'total' => max(1, $approved + $rejected + $pending),
        ];
    }

    /**
     * @param  Collection<int, BookingPayment>  $payments
     * @param  Collection<int, Booking>  $bookings
     * @return list<array{name: string, revenue: float, bookings: int, percent: float}>
     */
    private function buildRoomBreakdown(Collection $payments, Collection $bookings): array
    {
        $rooms = Room::query()->orderBy('sort_order')->get(['id', 'name']);
        $revenueByRoom = [];
        foreach ($payments as $p) {
            $roomId = $p->booking?->room_id;
            if ($roomId === null) {
                continue;
            }
            $signed = $p->payment_type === BookingPayment::TYPE_REFUND ? -(float) $p->amount : (float) $p->amount;
            $revenueByRoom[$roomId] = ($revenueByRoom[$roomId] ?? 0.0) + $signed;
        }

        $bookingsByRoom = $bookings->groupBy('room_id')->map->count()->all();
        $maxRev = max(1.0, ...array_values(array_map(fn ($v) => max(0.0, (float) $v), $revenueByRoom ?: [0])));

        $rows = [];
        foreach ($rooms as $room) {
            $rev = max(0.0, round((float) ($revenueByRoom[$room->id] ?? 0.0), 2));
            $cnt = (int) ($bookingsByRoom[$room->id] ?? 0);
            $rows[] = [
                'name' => $room->name,
                'revenue' => $rev,
                'bookings' => $cnt,
                'percent' => round(min(100.0, ($rev / $maxRev) * 100), 1),
            ];
        }

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $seoPoints
     * @return list<array{name: string, views: int, percent: float}>
     */
    private function buildChannelBreakdown(array $seoPoints): array
    {
        $totals = ['organic' => 0, 'line' => 0, 'direct' => 0, 'social' => 0];
        foreach ($seoPoints as $pt) {
            $totals['organic'] += (int) ($pt['organic'] ?? 0);
            $totals['line'] += (int) ($pt['line'] ?? 0);
            $totals['direct'] += (int) ($pt['direct'] ?? 0);
            $totals['social'] += (int) ($pt['social'] ?? 0);
        }

        $maxVal = max(1, ...array_values($totals));
        $labels = [
            'organic' => 'Google / Organic',
            'line' => 'LINE OA / LIFF',
            'direct' => 'Direct URL',
            'social' => 'Social Media',
        ];

        $out = [];
        foreach ($totals as $key => $val) {
            $out[] = [
                'name' => $labels[$key],
                'views' => $val,
                'percent' => round(min(100.0, ($val / $maxVal) * 100), 1),
            ];
        }

        return $out;
    }

    /**
     * จัดกลุ่มข้อมูลลง 7–15 แท่งเพื่อแสดงบนกราฟ Pixel-Block Matrix ได้คมชัดทุกช่วงเวลา
     *
     * @param  array<string, string>  $period
     * @param  Collection<int, BookingPayment>  $payments
     * @param  Collection<int, Booking>  $bookings
     * @param  list<array<string, mixed>>  $seoPoints
     * @return list<array<string, mixed>>
     */
    private function buildTrendBuckets(array $period, Collection $payments, Collection $bookings, array $seoPoints): array
    {
        $slots = $this->buildTimeSlots($period['range'], Carbon::parse($period['from']), Carbon::parse($period['to']));
        $lastSlotIdx = count($slots) - 1;
        $buckets = [];

        foreach ($slots as $idx => $slot) {
            $buckets[] = $this->aggregateSlot(
                $slot,
                $payments,
                $bookings,
                $seoPoints,
                $period['range'] === 'today' && $idx !== $lastSlotIdx
            );
        }

        return $this->attachBlockLevels($buckets);
    }

    /**
     * @return list<array{label: string, start: Carbon, end: Carbon}>
     */
    private function buildTimeSlots(string $range, Carbon $fromDate, Carbon $toDate): array
    {
        $start = $fromDate->copy()->startOfDay();
        $end = $toDate->copy()->endOfDay();

        if ($range === 'yearly') {
            $slots = [];
            for ($m = 1; $m <= 12; $m++) {
                $ms = $start->copy()->month($m)->startOfMonth();
                $slots[] = ['label' => self::THAI_MONTHS[$m], 'start' => $ms, 'end' => $ms->copy()->endOfMonth()];
            }

            return $slots;
        }

        if ($range === 'today') {
            $slots = [];
            for ($h = 0; $h < 24; $h += 2) {
                $hs = $start->copy()->addHours($h);
                $slots[] = ['label' => sprintf('%02d:00', $h), 'start' => $hs, 'end' => $hs->copy()->addHours(2)->subSecond()];
            }

            return $slots;
        }

        $days = $start->diffInDays($end) + 1;
        $step = $days > 14 ? (int) ceil($days / 12) : 1;
        $slots = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $slotEnd = $cursor->copy()->addDays($step - 1)->endOfDay();
            if ($slotEnd->gt($end)) {
                $slotEnd = $end->copy();
            }
            $label = $step === 1
                ? $cursor->day.' '.self::THAI_MONTHS[$cursor->month]
                : $cursor->day.'–'.$slotEnd->day;
            $slots[] = ['label' => $label, 'start' => $cursor->copy(), 'end' => $slotEnd];
            $cursor = $slotEnd->copy()->addSecond();
        }

        return $slots;
    }

    /**
     * @param  array{label: string, start: Carbon, end: Carbon}  $slot
     * @param  Collection<int, BookingPayment>  $payments
     * @param  Collection<int, Booking>  $bookings
     * @param  list<array<string, mixed>>  $seoPoints
     * @return array<string, mixed>
     */
    private function aggregateSlot(array $slot, Collection $payments, Collection $bookings, array $seoPoints, bool $zeroOutSeo): array
    {
        $roomRev = 0.0;
        $extrasRev = 0.0;
        foreach ($payments as $p) {
            if (! $p->paid_at || $p->paid_at->lt($slot['start']) || $p->paid_at->gt($slot['end'])) {
                continue;
            }
            $amt = $p->payment_type === BookingPayment::TYPE_REFUND ? -(float) $p->amount : (float) $p->amount;
            $bTotal = (float) ($p->booking?->total_amount ?? 0);
            $bExtras = (float) ($p->booking?->extras_amount ?? 0);
            $extrasRatio = ($bTotal > 0 && $bExtras > 0) ? min(1.0, $bExtras / $bTotal) : 0.0;
            $extrasPart = $amt * $extrasRatio;
            $roomRev += $amt - $extrasPart;
            $extrasRev += $extrasPart;
        }

        $liffCnt = 0;
        $adminCnt = 0;
        foreach ($bookings as $b) {
            if (! $b->created_at || $b->created_at->lt($slot['start']) || $b->created_at->gt($slot['end'])) {
                continue;
            }
            $b->source === 'line_liff' ? $liffCnt++ : $adminCnt++;
        }

        $viewsSum = 0;
        $clicksSum = 0;
        if (! $zeroOutSeo) {
            $dFrom = $slot['start']->copy()->startOfDay();
            $dTo = $slot['end']->copy()->endOfDay();
            foreach ($seoPoints as $pt) {
                $d = Carbon::parse($pt['date']);
                if ($d->between($dFrom, $dTo)) {
                    $viewsSum += (int) ($pt['views'] ?? 0);
                    $clicksSum += (int) ($pt['line_clicks'] ?? 0);
                }
            }
        }

        $roomRev = max(0.0, round($roomRev, 2));
        $extrasRev = max(0.0, round($extrasRev, 2));

        return [
            'label' => $slot['label'],
            'room_revenue' => $roomRev,
            'extras_revenue' => $extrasRev,
            'net_revenue' => round($roomRev + $extrasRev, 2),
            'liff_bookings' => $liffCnt,
            'admin_bookings' => $adminCnt,
            'bookings_total' => $liffCnt + $adminCnt,
            'views' => $viewsSum,
            'line_clicks' => $clicksSum,
        ];
    }

    /**
     * แปลงค่าจริงเป็นระดับบล็อก 0..10 แถวสำหรับกราฟ Pixel-Block Matrix
     *
     * @param  list<array<string, mixed>>  $buckets
     * @return list<array<string, mixed>>
     */
    private function attachBlockLevels(array $buckets): array
    {
        $maxRev = max(1.0, ...array_map(fn ($b) => (float) $b['net_revenue'], $buckets));
        $maxBook = max(1, ...array_map(fn ($b) => (int) $b['bookings_total'], $buckets));
        $maxTraffic = max(1, ...array_map(fn ($b) => (int) $b['views'] + (int) $b['line_clicks'], $buckets));

        foreach ($buckets as &$b) {
            $b['blocks'] = [
                'revenue' => $this->quantizeStackedPair((float) $b['room_revenue'], (float) $b['extras_revenue'], $maxRev),
                'source' => $this->quantizeStackedPair((float) $b['liff_bookings'], (float) $b['admin_bookings'], $maxBook),
                'traffic' => $this->quantizeStackedPair((float) $b['views'], (float) $b['line_clicks'], $maxTraffic),
            ];
        }

        return $buckets;
    }

    /**
     * @return array{base: int, top: int}
     */
    private function quantizeStackedPair(float $baseVal, float $topVal, float $maxVal, int $rows = 10): array
    {
        $total = $baseVal + $topVal;
        $totalBlocks = $total > 0 ? max(1, (int) round(($total / $maxVal) * $rows)) : 0;
        if ($totalBlocks === 0) {
            return ['base' => 0, 'top' => 0];
        }

        $topBlocks = $topVal > 0 ? max(1, (int) round(($topVal / $total) * $totalBlocks)) : 0;
        $baseBlocks = max(0, $totalBlocks - $topBlocks);

        if ($baseVal > 0 && $baseBlocks === 0 && $totalBlocks > 1) {
            $baseBlocks = 1;
            $topBlocks = $totalBlocks - 1;
        }

        return ['base' => $baseBlocks, 'top' => $topBlocks];
    }

    /**
     * @param  list<int|float>  $values
     * @return list<int>
     */
    private function normalizeSparkline(array $values): array
    {
        $slice = array_slice($values, -7);
        $max = max(1.0, ...array_map(fn ($v) => (float) $v, $slice ?: [0]));

        return array_map(
            fn ($v) => $v > 0 ? max(20, (int) round(((float) $v / $max) * 100)) : 12,
            $slice
        );
    }

    private function calcDelta(int|float $current, int|float $previous): float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
