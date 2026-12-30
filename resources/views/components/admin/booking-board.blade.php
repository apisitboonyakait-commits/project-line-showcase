@props([
    'viewMode' => 'table',
    'kpis',
    'calendar' => null,
    'roomCards' => null,
    'bookings' => null,
    'search' => '',
    'bookingStatus' => null,
    'paymentStatus' => null,
])

<div class="space-y-5">
    {{-- 4 KPI Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-[#13131A] border border-white/[0.07]">
            <p class="text-xs text-[#8E8E9E]">ใบจองรอยืนยัน</p>
            <p class="mt-2 text-2xl font-semibold text-amber-300 tabular-nums">{{ number_format($kpis['pending_bookings']) }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-[#13131A] border border-white/[0.07]">
            <p class="text-xs text-[#8E8E9E]">สลิปรอแอดมินตรวจ</p>
            <p class="mt-2 text-2xl font-semibold text-[#C4B5FD] tabular-nums">{{ number_format($kpis['pending_slips']) }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-[#13131A] border border-white/[0.07]">
            <p class="text-xs text-[#8E8E9E]">เช็กอินวันนี้</p>
            <p class="mt-2 text-2xl font-semibold text-white tabular-nums">{{ number_format($kpis['checkins_today']) }}</p>
        </div>
        <div class="p-4 rounded-2xl bg-[#13131A] border border-white/[0.07]">
            <p class="text-xs text-[#8E8E9E]">ยอดรับสุทธิเดือนนี้</p>
            <p class="mt-2 text-2xl font-semibold text-emerald-300 tabular-nums">฿{{ number_format($kpis['net_revenue_month']) }}</p>
        </div>
    </div>

    {{-- MAIN VIEW: CALENDAR | CARDS | TABLE --}}
    @if ($viewMode === 'calendar' && $calendar)
        <x-admin.booking-calendar :calendar="$calendar" />
    @elseif ($viewMode === 'cards' && $roomCards)
        <x-admin.booking-cards :roomCards="$roomCards" />
    @else
        {{-- Filter Bar --}}
        <form method="GET" action="{{ route('admin.bookings.index') }}" @submit.prevent="fetchBoard($event.target)" class="flex flex-wrap items-center gap-2.5">
            <input type="hidden" name="view" value="table">
            <input
                type="text"
                name="search"
                value="{{ $search }}"
                placeholder="ค้นหารหัสจอง, ชื่อลูกค้า, เบอร์โทร, ห้อง 001..."
                class="w-64 px-3.5 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white placeholder-[#6E6E7E] focus:border-[#A78BFA] focus:ring-0"
            >
            <select name="booking_status" @change="fetchBoard($event.target.form)" class="px-3 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                <option value="">ทุกสถานะใบจอง</option>
                <option value="0" @selected($bookingStatus === '0')>รอยืนยัน</option>
                <option value="1" @selected($bookingStatus === '1')>ยืนยันแล้ว</option>
                <option value="2" @selected($bookingStatus === '2')>เช็กอินแล้ว</option>
                <option value="3" @selected($bookingStatus === '3')>เช็กเอาต์แล้ว</option>
                <option value="4" @selected($bookingStatus === '4')>ยกเลิก</option>
            </select>
            <select name="payment_status" @change="fetchBoard($event.target.form)" class="px-3 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                <option value="">ทุกสถานะชำระเงิน</option>
                <option value="0" @selected($paymentStatus === '0')>ยังไม่ชำระ</option>
                <option value="1" @selected($paymentStatus === '1')>ชำระบางส่วน</option>
                <option value="2" @selected($paymentStatus === '2')>ชำระครบแล้ว</option>
                <option value="3" @selected($paymentStatus === '3')>ชำระเกินยอด</option>
                <option value="4" @selected($paymentStatus === '4')>คืนเงินแล้ว</option>
            </select>
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#1A1A26] border border-white/[0.09] text-xs font-medium text-white hover:border-[#A78BFA]/50">กรอง</button>
            @if ($search !== '' || $bookingStatus !== null || $paymentStatus !== null)
                <a href="{{ route('admin.bookings.index') }}" @click.prevent="fetchBoardUrl('{{ route('admin.bookings.index') }}')" class="text-xs text-[#9D9DAE] hover:text-white underline">ล้างตัวกรอง</a>
            @endif
        </form>

        {{-- Bookings Table --}}
        <div class="rounded-2xl bg-[#13131A] border border-white/[0.07] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-white/[0.07] bg-[#16161F] text-[11px] uppercase tracking-wider text-[#8E8E9E]">
                            <th class="py-3.5 px-4 font-medium">รหัสจอง / ลูกค้า</th>
                            <th class="py-3.5 px-4 font-medium">ห้องพัก &amp; เลขห้อง</th>
                            <th class="py-3.5 px-4 font-medium">วันเข้าพัก</th>
                            <th class="py-3.5 px-4 font-medium">ยอดรวม / ชำระแล้ว</th>
                            <th class="py-3.5 px-4 font-medium">สถานะจอง</th>
                            <th class="py-3.5 px-4 font-medium">สถานะการเงิน</th>
                            <th class="py-3.5 px-4 font-medium text-right">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/[0.06] text-sm">
                        @forelse ($bookings as $b)
                            @php
                                $pendingSlipSum = $b->pendingAmount();
                                $bStatusClass = match ($b->booking_status) {
                                    0 => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                    1 => 'bg-[#A78BFA]/15 text-[#DDD6FE] border-[#A78BFA]/30',
                                    2 => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                    3 => 'bg-white/10 text-[#C8C8D4] border-white/15',
                                    default => 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                                };
                                $pStatusClass = match ($b->payment_status) {
                                    2 => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30',
                                    1, 3 => 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                                    4 => 'bg-sky-500/15 text-sky-300 border-sky-500/30',
                                    default => 'bg-white/5 text-[#9D9DAE] border-white/10',
                                };
                            @endphp
                            <tr class="hover:bg-white/[0.02] transition-colors">
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <p class="font-mono text-xs text-[#C4B5FD]">{{ $b->booking_code }}</p>
                                        @if ($b->source === 'line')
                                            <span class="px-1.5 py-0.5 rounded bg-[#06C755]/20 text-[#4ADE80] border border-[#06C755]/35 text-[9px] font-semibold">LINE</span>
                                        @endif
                                    </div>
                                    <p class="font-medium text-white text-sm">{{ $b->customer_name }}</p>
                                    <p class="text-[11px] text-[#7D7D8E]">
                                        {{ $b->customer_phone ?: '-' }} · <span class="uppercase">{{ $b->source }}</span>
                                        @if ($b->lineUser?->display_name)
                                            · <span class="text-[#4ADE80]/90">{{ $b->lineUser->display_name }}</span>
                                        @endif
                                    </p>
                                </td>
                                <td class="py-3.5 px-4">
                                    <p class="text-white font-medium text-sm">{{ $b->room_name_snapshot }}</p>
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded-md bg-[#1B1B27] border border-white/[0.09] text-[11px] font-semibold text-[#DDD6FE]">
                                        ห้อง {{ $b->roomUnit?->room_number ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#D4D4DD]">
                                    <p>{{ $b->check_in_date->format('d/m/Y') }} &rarr; {{ $b->check_out_date->format('d/m/Y') }}</p>
                                    <p class="text-[#8E8E9E] mt-0.5">{{ $b->nights }} คืน · {{ $b->guests_count }} ท่าน</p>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap text-xs tabular-nums">
                                    <p class="text-white font-semibold">฿{{ number_format((float) $b->total_amount) }}</p>
                                    <p class="text-emerald-300">จ่ายจริง: ฿{{ number_format((float) $b->paid_amount) }}</p>
                                    @if ($pendingSlipSum > 0)
                                        <p class="text-amber-300 text-[11px]">รอตรวจสลิป: ฿{{ number_format($pendingSlipSum) }}</p>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-md border text-[11px] {{ $bStatusClass }}">
                                        {{ $b->bookingStatusLabel() }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="px-2 py-0.5 rounded-md border text-[11px] {{ $pStatusClass }}">
                                            {{ $b->paymentStatusLabel() }}
                                        </span>
                                        @if ($b->needsRefund())
                                            <span class="px-2 py-0.5 rounded-md bg-rose-500/20 border border-rose-500/40 text-[10px] text-rose-300 font-semibold">
                                                รอคืนเงิน
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openBookingDetail({{ $b->id }})"
                                        class="px-3.5 py-1.5 rounded-lg bg-[#1A1A25] border border-white/[0.09] text-xs font-medium text-[#E4E4EC] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                                    >จัดการ / สลิป</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 px-4 text-center text-sm text-[#7D7D8E]">ยังไม่มีรายการจองห้องพัก</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($bookings->hasPages())
                <div class="px-4 py-3 border-t border-white/[0.07]" data-ajax-pagination>
                    {{ $bookings->links() }}
                </div>
            @endif
        </div>
    @endif
</div>
