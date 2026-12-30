@extends('layouts.admin', ['activeNav' => 'dashboard', 'pageTitle' => 'ภาพรวมระบบ (Dashboard)'])

@section('title', 'Dashboard')

@section('content')
    @php
        $kpis = $dashboard['kpis'];
        $period = $dashboard['period'];
        $trend = $dashboard['trend'];
        $breakdown = $dashboard['breakdown'];
        $recentBookings = $dashboard['recentBookings'];
        $alerts = $breakdown['alerts'];
        $adminName = auth('admin')->user()?->username ?? 'Admin';

        $bookingStatusMeta = [
            \App\Models\Booking::STATUS_PENDING => ['label' => 'รอยืนยัน', 'cls' => 'bg-amber-500/15 text-amber-300 border-amber-500/30'],
            \App\Models\Booking::STATUS_CONFIRMED => ['label' => 'ยืนยันแล้ว', 'cls' => 'bg-sky-500/15 text-sky-300 border-sky-500/30'],
            \App\Models\Booking::STATUS_CHECKED_IN => ['label' => 'เช็กอินแล้ว', 'cls' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30'],
            \App\Models\Booking::STATUS_CHECKED_OUT => ['label' => 'เช็กเอาต์แล้ว', 'cls' => 'bg-white/[0.06] text-[#A1A1B5] border-white/10'],
            \App\Models\Booking::STATUS_CANCELLED => ['label' => 'ยกเลิก', 'cls' => 'bg-rose-500/15 text-rose-300 border-rose-500/30'],
        ];

        $recentRowsJson = $recentBookings->map(function ($b) use ($bookingStatusMeta) {
            $meta = $bookingStatusMeta[$b->booking_status] ?? ['label' => 'ไม่ระบุ', 'cls' => 'bg-white/10 text-[#A1A1B5] border-white/10'];
            $roomLabel = $b->room?->name ?? $b->room_name_snapshot ?? '-';
            $unitNum = $b->roomUnit?->room_number ? 'ห้อง '.$b->roomUnit->room_number : 'ยังไม่ระบุเลขห้อง';

            return [
                'id' => $b->id,
                'code' => $b->booking_code,
                'customer' => $b->customer_name,
                'phone' => $b->customer_phone ?: '-',
                'source' => $b->source === 'line_liff' ? 'LINE LIFF' : 'Admin',
                'room' => $roomLabel,
                'unit' => $unitNum,
                'dates' => ($b->check_in_date?->format('d M') ?? '').' – '.($b->check_out_date?->format('d M') ?? ''),
                'nights' => (int) $b->nights,
                'total' => (float) $b->total_amount,
                'paid' => (float) $b->paid_amount,
                'status_label' => $meta['label'],
                'status_cls' => $meta['cls'],
                'pending_slips' => (int) ($b->pending_slips_count ?? 0),
                'url' => route('admin.bookings.index', ['highlight' => $b->id]),
            ];
        })->values();
    @endphp

    <div
        class="space-y-5"
        x-data="{
            range: @js($period['range']),
            customOpen: false,
            from: @js($period['from']),
            to: @js($period['to']),
            chartMode: 'revenue',
            breakdownTab: 'rooms',
            hoveredIdx: null,
            search: '',
            trend: @js($trend),
            roomsBreakdown: @js($breakdown['rooms']),
            channelsBreakdown: @js($breakdown['channels']),
            healthBreakdown: @js($breakdown['health']),
            rows: @js($recentRowsJson),

            formatMoney(v) {
                return '฿' + Number(v || 0).toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
            },

            modeMeta() {
                if (this.chartMode === 'source') {
                    return {
                        title: 'สัดส่วนจำนวนการจอง (LINE LIFF vs Admin)',
                        baseLabel: 'จองผ่าน LINE LIFF',
                        topLabel: 'แอดมินรับจอง',
                        baseColor: 'bg-[#A78BFA]',
                        topColor: 'bg-emerald-400',
                    };
                }
                if (this.chartMode === 'traffic') {
                    return {
                        title: 'ปริมาณการเข้าชมเว็บ & คลิกจอง LINE',
                        baseLabel: 'ยอดเข้าชมเว็บ (Views)',
                        topLabel: 'คลิกจอง LINE',
                        baseColor: 'bg-[#A78BFA]',
                        topColor: 'bg-amber-400',
                    };
                }
                return {
                    title: 'แนวโน้มรายได้สุทธิ (ห้องพัก + บริการเสริม)',
                    baseLabel: 'รายได้ค่าห้องพัก',
                    topLabel: 'บริการเสริม & อื่นๆ',
                    baseColor: 'bg-[#8B5CF6]',
                    topColor: 'bg-[#DDD6FE]',
                };
            },

            cellClass(col, rowNumFromBottom) {
                const b = col.blocks[this.chartMode] || { base: 0, top: 0 };
                const total = b.base + b.top;
                if (rowNumFromBottom <= b.base) {
                    return this.modeMeta().baseColor + ' opacity-95';
                }
                if (rowNumFromBottom <= total) {
                    return this.modeMeta().topColor;
                }
                return 'bg-white/[0.045]';
            },

            filteredRows() {
                const q = this.search.trim().toLowerCase();
                if (!q) return this.rows;
                return this.rows.filter(r =>
                    r.code.toLowerCase().includes(q) ||
                    r.customer.toLowerCase().includes(q) ||
                    r.room.toLowerCase().includes(q) ||
                    r.unit.toLowerCase().includes(q)
                );
            },

            activeBreakdown() {
                if (this.breakdownTab === 'channels') {
                    return this.channelsBreakdown.map(c => ({
                        name: c.name,
                        valueText: Number(c.views).toLocaleString() + ' วิว',
                        subText: c.percent + '%',
                        percent: c.percent,
                    }));
                }
                if (this.breakdownTab === 'health') {
                    return this.healthBreakdown.map(h => ({
                        name: h.label,
                        valueText: h.hint,
                        subText: h.percent + '%',
                        percent: h.percent,
                    }));
                }
                return this.roomsBreakdown.map(r => ({
                    name: r.name,
                    valueText: this.formatMoney(r.revenue),
                    subText: r.bookings + ' จอง',
                    percent: r.percent,
                }));
            }
        }"
    >
        {{-- Top Greeting & Controls Row --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs text-[#8E8E9E] mb-1">
                    <span>Backoffice</span>
                    <span>›</span>
                    <span class="text-[#C4B5FD]">Overview</span>
                </div>
                <h1 class="text-2xl sm:text-[26px] font-semibold text-[#F4F4F6] tracking-tight">
                    สวัสดี, {{ $adminName }}
                </h1>
                <p class="mt-0.5 text-xs sm:text-sm text-[#8E8E9E]">
                    ภาพรวมรายได้ การจอง ห้องพัก และการเชื่อมต่อ LINE OA
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Preset Time Pills --}}
                <div class="inline-flex items-center rounded-xl bg-[#13131A] border border-white/[0.08] p-1 text-xs">
                    @foreach (['today' => 'วันนี้', '7d' => '7 วัน', '30d' => '30 วัน', 'yearly' => 'รายปี'] as $key => $label)
                        <a
                            href="{{ route('dashboard', ['range' => $key]) }}"
                            class="px-3 py-1.5 rounded-lg font-medium transition {{ $period['range'] === $key ? 'bg-[#A78BFA]/20 text-[#E9D5FF] border border-[#A78BFA]/30' : 'text-[#8E8E9E] hover:text-[#F4F4F6]' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                    <button
                        type="button"
                        @click="customOpen = !customOpen"
                        class="px-3 py-1.5 rounded-lg font-medium transition {{ $period['range'] === 'custom' ? 'bg-[#A78BFA]/20 text-[#E9D5FF] border border-[#A78BFA]/30' : 'text-[#8E8E9E] hover:text-[#F4F4F6]' }}"
                    >
                        กำหนดเอง
                    </button>
                </div>

                {{-- Active Date Badge --}}
                <div class="inline-flex items-center gap-2 rounded-xl bg-[#13131A] border border-white/[0.08] px-3 py-2 text-xs text-[#D4D4DD]">
                    <svg class="w-3.5 h-3.5 text-[#A78BFA]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>{{ $period['label'] }}</span>
                </div>
            </div>
        </div>

        {{-- Optional Custom Date Filter Drawer --}}
        <form
            x-show="customOpen"
            x-cloak
            action="{{ route('dashboard') }}"
            method="GET"
            class="rounded-2xl bg-[#13131A] border border-white/[0.08] p-4 flex flex-wrap items-end gap-3"
        >
            <input type="hidden" name="range" value="custom">
            <div>
                <label class="block text-[11px] text-[#8E8E9E] mb-1">ตั้งแต่วันที่</label>
                <input type="date" name="from" x-model="from" class="rounded-lg bg-[#0B0B0F] border border-white/10 px-3 py-1.5 text-xs text-[#F4F4F6]">
            </div>
            <div>
                <label class="block text-[11px] text-[#8E8E9E] mb-1">ถึงวันที่</label>
                <input type="date" name="to" x-model="to" class="rounded-lg bg-[#0B0B0F] border border-white/10 px-3 py-1.5 text-xs text-[#F4F4F6]">
            </div>
            <button type="submit" class="rounded-lg bg-[#A78BFA] text-[#0B0B0F] font-semibold px-4 py-1.5 text-xs hover:bg-[#C4B5FD] transition">
                กรองข้อมูล
            </button>
        </form>

        {{-- Row 1: 4 KPI Cards with Vertical Mini Sparklines --}}
        @php
            $cards = [
                [
                    'label' => 'รายได้สุทธิ (NET REVENUE)',
                    'value' => '฿'.number_format($kpis['net_revenue']['value'], 2),
                    'delta' => $kpis['net_revenue']['delta'],
                    'sub' => 'สลิปอนุมัติหักคืนเงิน',
                    'bars' => $kpis['net_revenue']['sparkline'],
                    'barColor' => 'bg-[#A78BFA]',
                ],
                [
                    'label' => 'จำนวนการจอง (BOOKINGS)',
                    'value' => number_format($kpis['total_bookings']['value']).' รายการ',
                    'delta' => $kpis['total_bookings']['delta'],
                    'sub' => 'เข้าพักวันนี้ '.$kpis['total_bookings']['occupied_units'].'/'.$kpis['total_bookings']['total_units'].' ห้อง ('.$kpis['total_bookings']['occupancy_rate'].'%)',
                    'bars' => $kpis['total_bookings']['sparkline'],
                    'barColor' => 'bg-sky-400',
                ],
                [
                    'label' => 'ผู้เข้าชมเว็บ & คลิก LINE',
                    'value' => number_format($kpis['traffic_line']['views']).' วิว',
                    'delta' => $kpis['traffic_line']['delta'],
                    'sub' => 'คลิกจอง LINE '.number_format($kpis['traffic_line']['line_clicks']).' ครั้ง',
                    'bars' => $kpis['traffic_line']['sparkline'],
                    'barColor' => 'bg-emerald-400',
                ],
                [
                    'label' => 'CONVERSION & สลิปรอตรวจ',
                    'value' => $kpis['conversion']['rate'].'%',
                    'delta' => null,
                    'sub' => ($kpis['conversion']['pending_slips'] > 0 ? $kpis['conversion']['pending_slips'].' สลิป • ' : '').'CTR '.$kpis['conversion']['ctr_percent'].'%',
                    'bars' => $kpis['conversion']['sparkline'],
                    'barColor' => $kpis['conversion']['pending_slips'] > 0 ? 'bg-amber-400' : 'bg-[#A78BFA]',
                    'link' => route('admin.bookings.index'),
                ],
            ];
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            @foreach ($cards as $card)
                <div class="rounded-2xl bg-[#13131A] border border-white/[0.08] p-4 sm:p-5 flex flex-col justify-between hover:border-white/[0.14] transition">
                    <div class="text-[11px] font-medium tracking-wider text-[#8E8E9E] uppercase">
                        {{ $card['label'] }}
                    </div>

                    <div class="mt-2.5 flex items-end justify-between gap-3">
                        <div class="text-2xl font-semibold text-[#F4F4F6] tracking-tight tabular-nums leading-none">
                            {{ $card['value'] }}
                        </div>

                        {{-- Mini Vertical Sparkline Bars --}}
                        <div class="flex items-end gap-1 h-9 shrink-0">
                            @foreach ($card['bars'] as $idx => $pct)
                                <span
                                    class="w-1.5 rounded-full {{ $idx === count($card['bars']) - 1 ? $card['barColor'] : 'bg-white/20' }}"
                                    style="height: {{ $pct }}%"
                                ></span>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-3.5 pt-2.5 border-t border-white/[0.06] flex items-center justify-between gap-2 text-xs">
                        @if ($card['delta'] !== null)
                            <span class="font-medium {{ $card['delta'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }}">
                                {{ $card['delta'] >= 0 ? '+' : '' }}{{ $card['delta'] }}%
                            </span>
                        @else
                            <span class="font-medium whitespace-nowrap shrink-0 {{ $kpis['conversion']['pending_slips'] > 0 ? 'text-amber-300' : 'text-emerald-400' }}">
                                {{ $kpis['conversion']['pending_slips'] > 0 ? 'รอตรวจ' : 'ระบบปกติ' }}
                            </span>
                        @endif

                        @if (!empty($card['link']))
                            <a href="{{ $card['link'] }}" class="text-[#C4B5FD] hover:text-white truncate transition">
                                {{ $card['sub'] }} →
                            </a>
                        @else
                            <span class="text-[#8E8E9E] truncate">{{ $card['sub'] }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Row 2: Matrix Pixel-Block Trend (65%) + Breakdown & Alerts (35%) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Left 65%: Stacked Pixel-Block Matrix Chart --}}
            <div class="lg:col-span-8 rounded-2xl bg-[#13131A] border border-white/[0.08] p-5 flex flex-col justify-between">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="text-xs font-medium tracking-wider text-[#8E8E9E] uppercase">
                            <span x-text="modeMeta().title"></span>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-4">
                            <span class="text-2xl font-semibold text-[#F4F4F6] tabular-nums">
                                <template x-if="chartMode === 'revenue'">
                                    <span>{{ '฿'.number_format($kpis['net_revenue']['value'], 2) }}</span>
                                </template>
                                <template x-if="chartMode === 'source'">
                                    <span>{{ number_format($kpis['total_bookings']['value']) }} จอง</span>
                                </template>
                                <template x-if="chartMode === 'traffic'">
                                    <span>{{ number_format($kpis['traffic_line']['views']) }} วิว</span>
                                </template>
                            </span>

                            <div class="flex items-center gap-3 text-xs text-[#D4D4DD]">
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" :class="modeMeta().baseColor"></span>
                                    <span x-text="modeMeta().baseLabel"></span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full" :class="modeMeta().topColor"></span>
                                    <span x-text="modeMeta().topLabel"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Mode Switcher (Revenue | Bookings Source | Traffic) --}}
                    <div class="inline-flex items-center rounded-xl bg-[#0B0B0F] border border-white/[0.08] p-1 text-xs self-start">
                        <button
                            type="button"
                            @click="chartMode = 'revenue'"
                            :class="chartMode === 'revenue' ? 'bg-[#1D1D28] text-[#F4F4F6] border border-white/10' : 'text-[#8E8E9E] hover:text-[#D4D4DD]'"
                            class="px-2.5 py-1 rounded-lg font-medium transition"
                        >
                            รายได้
                        </button>
                        <button
                            type="button"
                            @click="chartMode = 'source'"
                            :class="chartMode === 'source' ? 'bg-[#1D1D28] text-[#F4F4F6] border border-white/10' : 'text-[#8E8E9E] hover:text-[#D4D4DD]'"
                            class="px-2.5 py-1 rounded-lg font-medium transition"
                        >
                            แหล่งจอง
                        </button>
                        <button
                            type="button"
                            @click="chartMode = 'traffic'"
                            :class="chartMode === 'traffic' ? 'bg-[#1D1D28] text-[#F4F4F6] border border-white/10' : 'text-[#8E8E9E] hover:text-[#D4D4DD]'"
                            class="px-2.5 py-1 rounded-lg font-medium transition"
                        >
                            ทราฟฟิก
                        </button>
                    </div>
                </div>

                {{-- Pixel-Block Matrix Grid (10 Stacked Rows x N Columns) --}}
                <div class="relative mt-6 pt-2">
                    <div class="grid gap-1.5 sm:gap-2 items-end" :style="'grid-template-columns: repeat(' + trend.length + ', minmax(0, 1fr))'">
                        <template x-for="(col, idx) in trend" :key="idx">
                            <div
                                class="relative flex flex-col items-center group cursor-pointer"
                                @mouseenter="hoveredIdx = idx"
                                @mouseleave="hoveredIdx = null"
                            >
                                {{-- Hover Tooltip Popover --}}
                                <div
                                    x-show="hoveredIdx === idx"
                                    x-cloak
                                    class="absolute -top-20 z-20 w-44 rounded-xl bg-[#1C1C27] border border-white/15 px-3 py-2 text-[11px] shadow-2xl pointer-events-none"
                                    :class="idx >= trend.length - 3 ? 'right-0' : (idx <= 2 ? 'left-0' : '-translate-x-1/2 left-1/2')"
                                >
                                    <div class="font-semibold text-[#F4F4F6] mb-1" x-text="col.label"></div>
                                    <template x-if="chartMode === 'revenue'">
                                        <div class="space-y-0.5 text-[#D4D4DD]">
                                            <div class="flex justify-between">
                                                <span class="text-[#8E8E9E]">ค่าห้องพัก</span>
                                                <span class="tabular-nums" x-text="formatMoney(col.room_revenue)"></span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-[#8E8E9E]">บริการเสริม</span>
                                                <span class="tabular-nums" x-text="formatMoney(col.extras_revenue)"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="chartMode === 'source'">
                                        <div class="space-y-0.5 text-[#D4D4DD]">
                                            <div class="flex justify-between">
                                                <span class="text-[#8E8E9E]">LINE LIFF</span>
                                                <span x-text="col.liff_bookings + ' จอง'"></span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-[#8E8E9E]">Admin</span>
                                                <span x-text="col.admin_bookings + ' จอง'"></span>
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="chartMode === 'traffic'">
                                        <div class="space-y-0.5 text-[#D4D4DD]">
                                            <div class="flex justify-between">
                                                <span class="text-[#8E8E9E]">เข้าชมเว็บ</span>
                                                <span x-text="col.views + ' วิว'"></span>
                                            </div>
                                            <div class="flex justify-between">
                                                <span class="text-[#8E8E9E]">คลิก LINE</span>
                                                <span x-text="col.line_clicks + ' คลิก'"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                {{-- 10-Row Discrete Block Stack --}}
                                <div class="w-full flex flex-col gap-1 py-1 rounded-lg transition" :class="hoveredIdx === idx ? 'bg-white/[0.03]' : ''">
                                    <template x-for="r in [10,9,8,7,6,5,4,3,2,1]" :key="r">
                                        <div class="w-full h-3.5 sm:h-4 rounded-[3px] transition-all duration-150" :class="cellClass(col, r)"></div>
                                    </template>
                                </div>

                                {{-- X-Axis Label --}}
                                <span
                                    class="mt-2 text-[10px] sm:text-[11px] truncate max-w-full"
                                    :class="hoveredIdx === idx ? 'text-[#F4F4F6] font-semibold' : 'text-[#6E6E7E]'"
                                    x-text="col.label"
                                ></span>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Right 35%: Revenue & Operational Breakdown --}}
            <div class="lg:col-span-4 rounded-2xl bg-[#13131A] border border-white/[0.08] p-5 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium tracking-wider text-[#8E8E9E] uppercase">
                            REVENUE &amp; SYSTEM MIX
                        </span>
                        <div class="inline-flex rounded-lg bg-[#0B0B0F] border border-white/[0.08] p-0.5 text-[11px]">
                            <button type="button" @click="breakdownTab = 'rooms'" :class="breakdownTab === 'rooms' ? 'bg-[#1D1D28] text-[#F4F4F6]' : 'text-[#8E8E9E]'" class="px-2 py-1 rounded-md transition">ห้องพัก</button>
                            <button type="button" @click="breakdownTab = 'channels'" :class="breakdownTab === 'channels' ? 'bg-[#1D1D28] text-[#F4F4F6]' : 'text-[#8E8E9E]'" class="px-2 py-1 rounded-md transition">ช่องทาง</button>
                            <button type="button" @click="breakdownTab = 'health'" :class="breakdownTab === 'health' ? 'bg-[#1D1D28] text-[#F4F4F6]' : 'text-[#8E8E9E]'" class="px-2 py-1 rounded-md transition">สถานะ</button>
                        </div>
                    </div>

                    {{-- Live Operational Insight Banner (Real DB Alerts) --}}
                    <a
                        href="{{ route('admin.bookings.index') }}"
                        class="mt-3.5 block rounded-xl bg-[#0B0B0F] border border-[#A78BFA]/25 hover:border-[#A78BFA]/50 px-3.5 py-2.5 transition group"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs text-[#D4D4DD]">
                                สลิปรอตรวจ <strong class="text-[#C4B5FD]">{{ $alerts['pending_slips'] }}</strong> ใบ ·
                                เช็กอินวันนี้ <strong class="text-emerald-300">{{ $alerts['checkins_today'] }}</strong> ·
                                ปิดซ่อม <strong class="text-amber-300">{{ $alerts['maintenance_units'] }}</strong> ห้อง
                            </span>
                            <span class="text-xs text-[#A78BFA] group-hover:translate-x-0.5 transition">→</span>
                        </div>
                    </a>

                    {{-- Vertical Track Bars --}}
                    <div class="mt-5 grid gap-3 items-end" :style="'grid-template-columns: repeat(' + Math.max(1, activeBreakdown().length) + ', minmax(0, 1fr))'">
                        <template x-for="(item, idx) in activeBreakdown()" :key="idx">
                            <div class="flex flex-col items-center">
                                <span class="text-[11px] font-medium text-[#D4D4DD] tabular-nums mb-1.5" x-text="item.valueText"></span>
                                <div class="w-4 h-32 rounded-full bg-white/[0.06] overflow-hidden flex items-end p-0.5">
                                    <div
                                        class="w-full rounded-full bg-gradient-to-t from-[#7C3AED] to-[#C4B5FD] transition-all duration-300"
                                        :style="'height: ' + Math.max(10, item.percent) + '%'"
                                    ></div>
                                </div>
                                <span class="mt-2 text-[10px] text-[#8E8E9E] text-center leading-tight line-clamp-2" x-text="item.name"></span>
                                <span class="text-[10px] text-[#6E6E7E]" x-text="item.subText"></span>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-t border-white/[0.06] flex items-center justify-between text-xs text-[#8E8E9E]">
                    <span>เช็กเอาต์วันนี้ที่ยังไม่คืนห้อง</span>
                    <span class="font-medium text-[#F4F4F6]">{{ $alerts['checkouts_today'] }} ห้อง</span>
                </div>
            </div>
        </div>

        {{-- Row 3: Recent Bookings & Payments Table --}}
        <div class="rounded-2xl bg-[#13131A] border border-white/[0.08] overflow-hidden">
            <div class="p-4 sm:p-5 border-b border-white/[0.06] flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-[#F4F4F6]">รายการจองและสลิปล่าสุด (Recent Bookings)</h2>
                    <p class="text-xs text-[#8E8E9E]">แสดง 10 รายการล่าสุดจากหน้าเว็บและ LINE LIFF</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative">
                        <input
                            type="text"
                            x-model="search"
                            placeholder="ค้นหารหัสจอง / ชื่อ / ห้อง..."
                            class="w-56 rounded-xl bg-[#0B0B0F] border border-white/10 pl-3 pr-3 py-1.5 text-xs text-[#F4F4F6] placeholder-[#6E6E7E] focus:outline-none focus:border-[#A78BFA]/50"
                        >
                    </div>
                    <a
                        href="{{ route('admin.bookings.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#A78BFA]/15 hover:bg-[#A78BFA]/25 text-[#E9D5FF] border border-[#A78BFA]/30 px-3 py-1.5 text-xs font-medium transition"
                    >
                        <span>+ จัดการการจองทั้งหมด</span>
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-white/[0.06] text-[11px] uppercase tracking-wider text-[#8E8E9E] bg-[#0E0E13]">
                            <th class="py-3 px-4 font-medium">รหัสจอง</th>
                            <th class="py-3 px-4 font-medium">ผู้เข้าพัก</th>
                            <th class="py-3 px-4 font-medium">ห้องพัก &amp; เลขห้อง</th>
                            <th class="py-3 px-4 font-medium">สถานะ</th>
                            <th class="py-3 px-4 font-medium">วันเข้าพัก</th>
                            <th class="py-3 px-4 font-medium text-right">ยอดสุทธิ / จ่ายแล้ว</th>
                            <th class="py-3 px-4 font-medium text-right">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.05]">
                        <template x-for="row in filteredRows()" :key="row.id">
                            <tr class="hover:bg-white/[0.02] transition">
                                <td class="py-3 px-4 font-mono font-medium text-[#C4B5FD]" x-text="row.code"></td>
                                <td class="py-3 px-4">
                                    <div class="font-medium text-[#F4F4F6]" x-text="row.customer"></div>
                                    <div class="text-[11px] text-[#6E6E7E]" x-text="row.source + ' · ' + row.phone"></div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="text-[#D4D4DD]" x-text="row.room"></div>
                                    <div class="text-[11px] text-[#6E6E7E]" x-text="row.unit"></div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full border text-[11px] font-medium" :class="row.status_cls" x-text="row.status_label"></span>
                                        <template x-if="row.pending_slips > 0">
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-300 border border-amber-500/30 text-[10px]" x-text="'รอตรวจ ' + row.pending_slips + ' สลิป'"></span>
                                        </template>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-[#D4D4DD]">
                                    <div x-text="row.dates"></div>
                                    <div class="text-[11px] text-[#6E6E7E]" x-text="row.nights + ' คืน'"></div>
                                </td>
                                <td class="py-3 px-4 text-right tabular-nums">
                                    <div class="font-semibold text-[#F4F4F6]" x-text="formatMoney(row.total)"></div>
                                    <div class="text-[11px] text-emerald-400" x-text="'ชำระแล้ว ' + formatMoney(row.paid)"></div>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a :href="row.url" class="inline-flex items-center px-2.5 py-1 rounded-lg bg-white/[0.05] hover:bg-white/[0.1] text-[#D4D4DD] transition">
                                        ดูใบจอง
                                    </a>
                                </td>
                            </tr>
                        </template>
                        <template x-if="filteredRows().length === 0">
                            <tr>
                                <td colspan="7" class="py-8 text-center text-[#8E8E9E]">
                                    ไม่พบรายการจองที่ตรงกับคำค้นหา
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
