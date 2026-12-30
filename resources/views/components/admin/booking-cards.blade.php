@props(['roomCards'])

@php
    $cards = $roomCards['cards'] ?? [];
    $groupedCards = collect($cards)->groupBy('room_id');
    $checkIn = $roomCards['check_in'] ?? now()->toDateString();
    $checkOut = $roomCards['check_out'] ?? now()->addDay()->toDateString();
    $roomFilterId = $roomCards['room_id'] ?? null;
    $roomsList = $roomCards['rooms_list'] ?? [];
    $totalUnits = (int) ($roomCards['total_units'] ?? 0);
    $availableUnits = (int) ($roomCards['available_units'] ?? 0);
@endphp

<div class="space-y-4">
    {{-- Filter Bar: เช็กช่วงวันว่าง & กรองตามประเภทห้อง (AJAX) --}}
    <div class="rounded-2xl bg-[#13131A] border border-white/[0.08] p-3.5 flex flex-col lg:flex-row lg:items-end justify-between gap-3">
        <form
            method="GET"
            action="{{ route('admin.bookings.index') }}"
            @submit.prevent="fetchBoard($event.target)"
            class="flex flex-wrap items-end gap-2.5"
        >
            <input type="hidden" name="view" value="cards">
            <div>
                <label class="block text-[10px] text-[#8E8E9E] mb-1">เช็กอิน (เช็กว่าง)</label>
                <input
                    type="date"
                    name="card_check_in"
                    min="{{ now()->toDateString() }}"
                    value="{{ $checkIn }}"
                    @change="
                        const co = $event.target.form.querySelector('[name=card_check_out]');
                        if (co && co.value <= $event.target.value) {
                            const d = new Date($event.target.value);
                            d.setDate(d.getDate() + 1);
                            co.value = d.toISOString().slice(0, 10);
                        }
                        fetchBoard($event.target.form);
                    "
                    class="px-2.5 py-1.5 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:outline-none"
                >
            </div>
            <div>
                <label class="block text-[10px] text-[#8E8E9E] mb-1">เช็กเอาต์</label>
                <input
                    type="date"
                    name="card_check_out"
                    min="{{ now()->addDay()->toDateString() }}"
                    value="{{ $checkOut }}"
                    @change="fetchBoard($event.target.form)"
                    class="px-2.5 py-1.5 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:outline-none"
                >
            </div>
            <div>
                <label class="block text-[10px] text-[#8E8E9E] mb-1">ประเภทห้องพัก</label>
                <select
                    name="card_room_id"
                    @change="fetchBoard($event.target.form)"
                    class="px-2.5 py-1.5 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:outline-none"
                >
                    <option value="">ทุกประเภทห้อง</option>
                    @foreach ($roomsList as $rOpt)
                        <option value="{{ $rOpt['id'] }}" @selected((int) $roomFilterId === (int) $rOpt['id'])>{{ $rOpt['name'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-[#A78BFA]/20 hover:bg-[#A78BFA]/30 border border-[#A78BFA]/40 text-xs font-medium text-[#DDD6FE] transition-colors">
                เช็กวันว่าง
            </button>
        </form>

        <div class="flex items-center gap-2.5 text-xs">
            <span class="px-2.5 py-1.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 font-medium tabular-nums">
                ว่าง {{ $availableUnits }} / {{ $totalUnits }} ห้อง
            </span>
            <button
                type="button"
                @click="switchView('calendar', '{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $checkIn]) }}')"
                class="px-3 py-1.5 rounded-xl bg-white/[0.06] hover:bg-white/[0.12] border border-white/10 text-[#D4D4DD] transition-colors"
            >
                ดูปฏิทินเต็ม &rarr;
            </button>
        </div>
    </div>

    @if ($groupedCards->isNotEmpty())
        {{-- Grouped Compact Cards by Room Category --}}
        <div class="space-y-4">
            @foreach ($groupedCards as $roomGroup)
                @php
                    $first = $roomGroup->first();
                    $groupTotal = $roomGroup->count();
                    $groupFree = $roomGroup->where('range_state', 'available')->count();
                @endphp
                <section class="rounded-2xl bg-[#111118] border border-white/[0.07] p-4 space-y-3">
                    {{-- Room Type Category Header --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-white/[0.06]">
                        <div class="flex items-center gap-3 min-w-0">
                            <img
                                src="{{ asset(ltrim($first['image_url'], '/')) }}"
                                alt="{{ $first['room_name'] }}"
                                class="w-11 h-11 rounded-xl object-cover border border-white/10 shrink-0"
                            >
                            <div class="min-w-0">
                                <h2 class="text-sm sm:text-base font-semibold text-white truncate">{{ $first['room_name'] }}</h2>
                                <p class="text-[11px] text-[#8E8E9E] truncate">
                                    ฿{{ number_format($first['price_per_night']) }}/คืน · {{ $first['bed_type'] }} · สูงสุด {{ $first['max_guests'] }} ท่าน
                                </p>
                            </div>
                        </div>

                        <span class="px-2.5 py-1 rounded-full text-[11px] font-medium tabular-nums {{ $groupFree > 0 ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-rose-500/15 text-rose-300 border border-rose-500/30' }}">
                            ว่าง {{ $groupFree }} / {{ $groupTotal }} ห้อง
                        </span>
                    </div>

                    {{-- Compact Cards Grid inside Category --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3">
                        @foreach ($roomGroup as $card)
                            @php
                                $stateBadge = match ($card['range_state']) {
                                    'available' => ['label' => 'ว่าง', 'cls' => 'bg-emerald-500/15 text-emerald-300 border-emerald-500/35', 'dot' => 'bg-emerald-400'],
                                    'booked' => ['label' => 'ติดจอง', 'cls' => 'bg-amber-500/15 text-amber-300 border-amber-500/35', 'dot' => 'bg-amber-400'],
                                    'blocked' => ['label' => 'บล็อก', 'cls' => 'bg-rose-500/15 text-rose-300 border-rose-500/35', 'dot' => 'bg-rose-400'],
                                    default => ['label' => 'ปิดซ่อม', 'cls' => 'bg-rose-500/15 text-rose-300 border-rose-500/35', 'dot' => 'bg-rose-400'],
                                };
                            @endphp
                            <div class="rounded-xl bg-[#161620] border border-white/[0.08] hover:border-white/20 p-3 flex flex-col justify-between gap-2.5 transition-colors">
                                {{-- Top: Room Number & Status --}}
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="w-2 h-2 rounded-full {{ $stateBadge['dot'] }} shrink-0"></span>
                                        <span class="text-sm font-bold text-white truncate">ห้อง {{ $card['room_number'] }}</span>
                                        @if ($card['floor'] !== '-')
                                            <span class="text-[10px] text-[#7D7D8E]">ช.{{ $card['floor'] }}</span>
                                        @endif
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] font-semibold shrink-0 {{ $stateBadge['cls'] }}">
                                        {{ $stateBadge['label'] }}
                                    </span>
                                </div>

                                {{-- Compact Schedule List --}}
                                <div class="rounded-lg bg-[#0E0E14] border border-white/[0.05] p-2 space-y-1 min-h-[76px]">
                                    <div class="flex items-center justify-between gap-1 text-[10px] text-[#7D7D8E]">
                                        <span>
                                            คิวพัก
                                            @if (($card['total_upcoming_count'] ?? 0) > 3)
                                                <span class="text-[#C4B5FD]">({{ $card['total_upcoming_count'] }})</span>
                                            @endif
                                        </span>
                                        @if ($card['next_available_date'])
                                            <span class="text-emerald-300/90">ว่าง {{ \Carbon\Carbon::parse($card['next_available_date'])->format('d/m') }}</span>
                                        @elseif ($card['unit_status'] === 1)
                                            <span class="text-amber-300/90">เต็มยาว &gt;365 วัน</span>
                                        @endif
                                    </div>

                                    @forelse ($card['upcoming_stays'] as $stay)
                                        <div class="flex items-center justify-between gap-1.5 text-[10px] py-0.5 px-1.5 rounded {{ $stay['type'] === 'booking' ? 'bg-white/[0.04]' : 'bg-rose-500/10' }}">
                                            <span class="font-mono text-[#DDD6FE] shrink-0">{{ $stay['dates_label'] }}</span>
                                            <span class="truncate text-[#B8B8C7]">{{ $stay['label'] }}</span>
                                            @if ($stay['type'] === 'booking')
                                                <button
                                                    type="button"
                                                    @click="openBookingDetail({{ $stay['booking_id'] }})"
                                                    class="text-[#A78BFA] hover:underline shrink-0"
                                                >ดู</button>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="py-3 text-center text-[10px] text-emerald-300/75">
                                            ว่างตลอดช่วงถัดไป
                                        </div>
                                    @endforelse
                                </div>

                                {{-- Compact Action Footer --}}
                                <div class="flex items-center gap-1.5">
                                    @if ($card['range_state'] === 'available')
                                        <button
                                            type="button"
                                            @click="prefillCreate({{ $card['room_id'] }}, {{ $card['id'] }}, '{{ $checkIn }}', '{{ $checkOut }}')"
                                            class="flex-1 py-1.5 px-2 rounded-lg bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-[11px] font-semibold transition-colors"
                                        >+ จอง</button>
                                    @elseif ($card['current_booking'])
                                        <button
                                            type="button"
                                            @click="openBookingDetail({{ $card['current_booking']['id'] }})"
                                            class="flex-1 py-1.5 px-2 rounded-lg bg-amber-500/20 hover:bg-amber-500/30 border border-amber-500/35 text-amber-200 text-[11px] font-semibold transition-colors truncate"
                                        >{{ $card['current_booking']['booking_code'] }}</button>
                                    @else
                                        <button
                                            type="button"
                                            @click="switchView('calendar', '{{ route('admin.bookings.index', ['view' => 'calendar', 'start_date' => $checkIn]) }}')"
                                            class="flex-1 py-1.5 px-2 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] text-white text-[11px] font-medium transition-colors"
                                        >ดูปฏิทิน</button>
                                    @endif

                                    <button
                                        type="button"
                                        @click="openUnitCalendar({{ $card['id'] }}, '{{ substr($checkIn, 0, 7) }}')"
                                        title="ดูปฏิทินวันว่าง–ไม่ว่างของห้องนี้"
                                        class="px-2 py-1.5 rounded-lg bg-white/[0.05] hover:bg-[#A78BFA]/20 border border-white/10 hover:border-[#A78BFA]/45 text-[11px] text-[#DDD6FE] transition-colors shrink-0"
                                    >📅</button>

                                    <button
                                        type="button"
                                        @click="toggleUnitFromCard('{{ $card['toggle_url'] }}', '{{ $card['room_number'] }}', {{ $card['unit_status'] }})"
                                        class="px-2 py-1.5 rounded-lg border text-[10px] transition-colors shrink-0 {{ $card['unit_status'] === 1 ? 'bg-white/[0.03] border-white/10 text-[#9D9DAE] hover:text-rose-300 hover:border-rose-500/35' : 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300 hover:bg-emerald-500/25' }}"
                                    >
                                        {{ $card['unit_status'] === 1 ? 'ปิดซ่อม' : 'เปิดใช้' }}
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    @else
        <div class="rounded-2xl bg-[#13131A] border border-dashed border-white/15 p-10 text-center space-y-2">
            <p class="text-sm font-medium text-white">ยังไม่มีข้อมูลเลขห้องพักในหมวดหมู่นี้</p>
            <p class="text-xs text-[#8E8E9E]">กดปุ่ม "จัดการเลขห้อง" ด้านบนเพื่อเพิ่มหมายเลขห้องพัก (001, 002...)</p>
        </div>
    @endif
</div>
