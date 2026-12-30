@props([
    'calendar',
])

@php
    $start = \Carbon\Carbon::parse($calendar['start_date']);
    $prevDate = $start->copy()->subDays(7)->toDateString();
    $nextDate = $start->copy()->addDays(7)->toDateString();
    $todayDate = now()->subDay()->toDateString();
@endphp

<div class="rounded-2xl bg-[#13131A] border border-white/[0.07] overflow-hidden">
    {{-- Calendar Controls --}}
    <div class="px-5 py-3.5 border-b border-white/[0.07] flex flex-wrap items-center justify-between gap-3 bg-[#16161F]">
        <div class="flex items-center gap-2">
            <a
                href="{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $prevDate]) }}"
                @click.prevent="fetchBoardUrl('{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $prevDate]) }}')"
                class="px-3 py-1.5 rounded-lg bg-[#0E0E13] border border-white/[0.08] text-xs text-[#C8C8D4] hover:text-white transition-colors"
            >&larr; 7 วันก่อน</a>
            <a
                href="{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $todayDate]) }}"
                @click.prevent="fetchBoardUrl('{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $todayDate]) }}')"
                class="px-3 py-1.5 rounded-lg bg-[#A78BFA]/15 border border-[#A78BFA]/30 text-xs font-medium text-[#DDD6FE] hover:bg-[#A78BFA]/25 transition-colors"
            >วันนี้</a>
            <a
                href="{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $nextDate]) }}"
                @click.prevent="fetchBoardUrl('{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $nextDate]) }}')"
                class="px-3 py-1.5 rounded-lg bg-[#0E0E13] border border-white/[0.08] text-xs text-[#C8C8D4] hover:text-white transition-colors"
            >7 วันถัดไป &rarr;</a>
        </div>

        <div class="flex flex-wrap items-center gap-3 text-[11px] text-[#9D9DAE]">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500/20 border border-emerald-500/40"></span> ว่าง (คลิกจองได้)</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500/25 border border-amber-400/50"></span> รอยืนยัน</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-[#A78BFA]/30 border border-[#A78BFA]/60"></span> ยืนยัน / เข้าพัก</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-rose-500/25 border border-rose-500/50"></span> ปิดซ่อมบำรุง</span>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full border-collapse min-w-[960px]">
            <thead>
                <tr class="border-b border-white/[0.07] bg-[#121219]">
                    <th class="sticky left-0 z-20 bg-[#121219] py-3 px-4 text-left text-[11px] uppercase tracking-wider text-[#8E8E9E] w-48 border-r border-white/[0.07]">
                        ประเภท / เลขห้อง
                    </th>
                    @foreach ($calendar['days'] as $day)
                        <th class="py-2.5 px-1.5 text-center border-r border-white/[0.04] {{ $day['is_today'] ? 'bg-[#A78BFA]/10' : '' }}">
                            <p class="text-[10px] text-[#7D7D8E]">{{ $day['weekday'] }}</p>
                            <p class="text-xs font-semibold {{ $day['is_today'] ? 'text-[#DDD6FE]' : 'text-[#E4E4EC]' }} tabular-nums">{{ $day['day'] }}</p>
                            <p class="text-[9px] text-[#6E6E7E]">{{ $day['month'] }}</p>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-white/[0.05] text-xs">
                @forelse ($calendar['groups'] as $group)
                    <tr class="bg-[#181822]">
                        <td colspan="{{ count($calendar['days']) + 1 }}" class="py-2 px-4 font-medium text-[#DDD6FE] text-xs">
                            {{ $group['room_name'] }}
                            <span class="ml-2 text-[11px] font-normal text-[#8E8E9E]">฿{{ number_format($group['price_per_night']) }} / คืน · {{ count($group['units']) }} ห้อง</span>
                        </td>
                    </tr>

                    @forelse ($group['units'] as $unit)
                        <tr class="hover:bg-white/[0.015]">
                            <td class="sticky left-0 z-10 bg-[#13131A] py-2.5 px-4 border-r border-white/[0.07]">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-semibold text-white">ห้อง {{ $unit['room_number'] }}</span>
                                        @if ($unit['floor'])
                                            <span class="ml-1 text-[10px] text-[#7D7D8E]">ชั้น {{ $unit['floor'] }}</span>
                                        @endif
                                    </div>
                                    @if ($unit['status'] === 0)
                                        <span class="px-1.5 py-0.5 rounded bg-rose-500/15 text-rose-300 text-[9px]">ซ่อม</span>
                                    @endif
                                </div>
                            </td>

                            @foreach ($unit['cells'] as $cell)
                                <td
                                    colspan="{{ $cell['span'] ?? 1 }}"
                                    class="p-1 border-r border-white/[0.04] text-center align-middle"
                                >
                                    @if ($cell['state'] === 'booked')
                                        @php
                                            $isPending = ($cell['booking_status'] ?? 0) === 0;
                                            $cellClass = $isPending
                                                ? 'bg-amber-500/20 border-amber-400/50 text-amber-200 hover:bg-amber-500/30'
                                                : 'bg-[#A78BFA]/25 border-[#A78BFA]/60 text-[#EDE9FE] hover:bg-[#A78BFA]/35';
                                        @endphp
                                        <button
                                            type="button"
                                            @click="openBookingDetail({{ $cell['booking_id'] }})"
                                            title="{{ $cell['booking_code'] }} · {{ $cell['label'] }} ({{ $cell['nights'] ?? 1 }} คืน)"
                                            class="w-full h-8 px-2.5 rounded-lg border text-[11px] font-medium flex items-center justify-between gap-2 truncate transition-colors {{ $cellClass }}"
                                        >
                                            <span class="truncate">{{ $cell['label'] }}</span>
                                            <span class="text-[10px] opacity-80 font-mono shrink-0">{{ $cell['booking_code'] }}</span>
                                        </button>
                                    @elseif ($cell['state'] === 'blocked')
                                        <div
                                            title="{{ $cell['label'] }}"
                                            class="w-full h-8 px-2 rounded-lg bg-rose-500/15 border border-rose-500/30 text-[10px] text-rose-300 flex items-center justify-center gap-1.5"
                                        >
                                            <span class="truncate">ปิดซ่อม · {{ $cell['label'] }}</span>
                                            @if (! empty($cell['block_id']))
                                                <form method="POST" action="{{ route('admin.bookings.blocks.destroy', $cell['block_id']) }}" @submit.prevent="destroyBlockAjax($event)">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" :disabled="ajaxBusy" class="w-4 h-4 rounded bg-rose-500/25 hover:bg-rose-500 disabled:opacity-50 text-rose-200 hover:text-white inline-flex items-center justify-center text-[10px] transition-colors shrink-0" title="ปลดล็อก">&times;</button>
                                                </form>
                                            @endif
                                        </div>
                                    @else
                                        <button
                                            type="button"
                                            @click="prefillCreate({{ $group['room_id'] }}, {{ $unit['id'] }}, '{{ $cell['date'] }}')"
                                            title="ว่าง — คลิกเพื่อสร้างใบจองหรือบล็อกห้อง {{ $unit['room_number'] }} วันที่ {{ $cell['date'] }}"
                                            class="w-full h-8 rounded-lg bg-emerald-500/[0.06] hover:bg-emerald-500/20 border border-transparent hover:border-emerald-500/40 text-[10px] text-emerald-300/60 hover:text-emerald-200 transition-colors"
                                        >+</button>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($calendar['days']) + 1 }}" class="py-3 px-4 text-[11px] text-[#7D7D8E]">
                                ยังไม่ได้เพิ่มเลขห้องในประเภทนี้ (กดปุ่ม "จัดการเลขห้อง" ด้านบนเพื่อเพิ่มห้อง 001, 002...)
                            </td>
                        </tr>
                    @endforelse
                @empty
                    <tr>
                        <td colspan="{{ count($calendar['days']) + 1 }}" class="py-10 text-center text-sm text-[#7D7D8E]">
                            ยังไม่มีข้อมูลห้องพักในระบบ
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
