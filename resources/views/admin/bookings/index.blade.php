@extends('layouts.admin', ['activeNav' => 'bookings', 'pageTitle' => 'การจองห้องพัก'])

@section('title', 'การจองห้องพัก')

@section('content')
    @php
        $roomsJson = $rooms->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'price_per_night' => (float) $r->price_per_night,
            'max_guests' => (int) $r->max_guests,
            'units' => $r->units->map(fn ($u) => [
                'id' => $u->id,
                'room_id' => $u->room_id,
                'room_number' => $u->room_number,
                'floor' => $u->floor,
                'status' => (int) $u->status,
                'toggle_url' => route('admin.room-units.toggle', $u),
                'destroy_url' => route('admin.room-units.destroy', $u),
            ])->values()->all(),
        ])->values()->all();

        $addonsJson = ($addons ?? collect())->map(fn ($a) => [
            'id' => $a->id,
            'name' => $a->name,
            'price' => (float) $a->price,
            'charge_type' => $a->charge_type,
            'charge_type_label' => $a->chargeTypeLabel(),
            'max_quantity' => (int) $a->max_quantity,
        ])->values()->all();

        $workspaceConfig = [
            'rooms' => $roomsJson,
            'addons' => $addonsJson,
            'detailBaseUrl' => url('/admin/bookings'),
            'openBookingId' => $openBookingId,
            'viewMode' => $viewMode,
            'todayDate' => now()->toDateString(),
            'defaultCheckIn' => now()->toDateString(),
            'defaultCheckOut' => now()->addDay()->toDateString(),
            'contactPhone' => $contactPhone,
            'contactAddress' => $contactAddress,
        ];
    @endphp

    <div
        class="space-y-5"
        x-data="bookingWorkspace(@js($workspaceConfig))"
        @keydown.escape.window="closeAllModals()"
    >
        {{-- Header & Primary Controls --}}
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-medium text-[#F4F4F6] tracking-tight">การจองห้องพัก &amp; ตรวจสอบสลิป</h1>
                <p class="mt-1 text-xs sm:text-sm text-[#8E8E9E]">จัดการใบจอง ปฏิทินแยกเลขห้อง และตรวจสอบอนุมัติสลิปการชำระเงิน</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Table / Calendar Switcher (AJAX) --}}
                <div class="inline-flex p-1 rounded-xl bg-[#13131A] border border-white/[0.08]">
                    <a
                        href="{{ route('admin.bookings.index', ['view' => 'table']) }}"
                        @click.prevent="switchView('table', '{{ route('admin.bookings.index', ['view' => 'table']) }}')"
                        :class="viewMode === 'table' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >ตารางรายการ</a>
                    <a
                        href="{{ route('admin.bookings.index', ['view' => 'cards']) }}"
                        @click.prevent="switchView('cards', '{{ route('admin.bookings.index', ['view' => 'cards']) }}')"
                        :class="viewMode === 'cards' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >การ์ดรายห้อง</a>
                    <a
                        href="{{ route('admin.bookings.index', ['view' => 'calendar']) }}"
                        @click.prevent="switchView('calendar', '{{ route('admin.bookings.index', ['view' => 'calendar']) }}')"
                        :class="viewMode === 'calendar' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors"
                    >ปฏิทินรายเลขห้อง</a>
                </div>

                <button
                    type="button"
                    @click="unitsError = ''; unitsModal = true"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-500/15 border border-emerald-500/35 text-xs font-medium text-emerald-300 hover:bg-emerald-500/25 hover:border-emerald-400/60 transition-colors"
                >จัดการเลขห้อง</button>

                <button
                    type="button"
                    @click="openCreateModal()"
                    class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors"
                >+ สร้างใบจองใหม่</button>
            </div>
        </div>

        {{-- Alerts (fallback for non-JS redirects) --}}
        @if (session('status'))
            <div class="px-4 py-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs sm:text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif
        @if (session('warning'))
            <div class="px-4 py-3 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs sm:text-sm text-amber-200">
                {{ session('warning') }}
            </div>
        @endif
        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs sm:text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- AJAX Board Container (KPIs + Calendar/Table) --}}
        <div
            x-ref="boardContainer"
            @click="handleBoardPagination($event)"
            :class="boardLoading ? 'opacity-60 pointer-events-none transition-opacity' : 'transition-opacity'"
        >
            <x-admin.booking-board
                :viewMode="$viewMode"
                :kpis="$kpis"
                :calendar="$calendar"
                :roomCards="$roomCards ?? null"
                :bookings="$bookings"
                :search="$search"
                :bookingStatus="$bookingStatus"
                :paymentStatus="$paymentStatus"
            />
        </div>

        <x-admin.booking-create-modal :rooms="$rooms" :addons="$addons ?? collect()" />
        <x-admin.unit-calendar-modal />
        <x-admin.room-units-modal />
        <x-admin.booking-detail-modal />
    </div>
@endsection
