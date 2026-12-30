<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17120F">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>จองห้องพัก & เช็กการจอง | Aurelia Cove</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script charset="utf-8" src="https://static.line-scdn.net/liff/edge/2/sdk.js"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        html, body {
            touch-action: manipulation;
            -webkit-text-size-adjust: 100%;
            background-color: #F5EDE2;
            color: #241D18;
            font-family: 'Noto Sans Thai', 'Plus Jakarta Sans', sans-serif;
        }
        .font-luxury {
            font-family: 'Cormorant Garamond', 'Noto Serif Thai', serif;
        }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="min-h-screen antialiased pb-12 select-none">
    <div
        x-data="liffApp(@js($liffConfig))"
        class="max-w-lg mx-auto min-h-screen flex flex-col"
    >
        {{-- Header Bar (Warm Luxury Obsidian + Gold) --}}
        <header class="bg-[#17120F] text-[#FBF8F3] px-4 py-3.5 border-b border-[#8E633A]/30 sticky top-0 z-30 shadow-md">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="font-luxury text-xl tracking-wide text-[#FBF8F3] leading-none">AURELIA COVE</p>
                    <p class="text-[11px] tracking-[0.18em] uppercase text-[#D6BE9B] mt-1">LINE Booking &amp; Stay</p>
                </div>

                <div class="flex items-center gap-2">
                    <template x-if="profile.display_name">
                        <div class="flex items-center gap-2 bg-white/10 border border-white/15 rounded-full pl-1.5 pr-3 py-1">
                            <img
                                x-show="profile.picture_url"
                                :src="profile.picture_url"
                                alt=""
                                class="w-6 h-6 rounded-full object-cover border border-[#D6BE9B]/50"
                            >
                            <span class="text-xs font-medium text-[#FBF8F3] max-w-[110px] truncate" x-text="profile.display_name"></span>
                        </div>
                    </template>
                    <template x-if="!profile.display_name && loadingSession">
                        <span class="text-[11px] text-[#D6BE9B]">กำลังเชื่อมต่อ...</span>
                    </template>
                </div>
            </div>

            {{-- Segmented 2-Tab Navigation --}}
            <nav class="grid grid-cols-2 gap-1.5 bg-[#241D18] p-1 rounded-xl mt-3 border border-white/10" aria-label="เมนูหลัก">
                <button
                    type="button"
                    @click="switchTab('book')"
                    :class="tab === 'book'
                        ? 'bg-[#8E633A] text-white shadow-sm'
                        : 'text-[#D6BE9B] hover:text-white'"
                    class="py-2 px-3 rounded-lg text-xs font-semibold transition-colors"
                >
                    จองห้องพัก
                </button>
                <button
                    type="button"
                    @click="switchTab('bookings')"
                    :class="tab === 'bookings'
                        ? 'bg-[#8E633A] text-white shadow-sm'
                        : 'text-[#D6BE9B] hover:text-white'"
                    class="py-2 px-3 rounded-lg text-xs font-semibold transition-colors flex items-center justify-center gap-1.5"
                >
                    <span>การจองของฉัน</span>
                    <span
                        x-show="activePendingCount > 0"
                        x-text="activePendingCount"
                        class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 rounded-full bg-amber-300 text-[#17120F] text-[10px] font-bold"
                    ></span>
                </button>
            </nav>
        </header>

        {{-- LINE Auth Warning / Login CTA --}}
        <div x-show="needsLogin || authError" x-cloak class="px-4 pt-4">
            <div class="bg-[#FBF8F3] border border-[#8E633A]/40 rounded-2xl p-4 shadow-sm">
                <p class="text-sm font-semibold text-[#241D18]" x-text="needsLogin ? 'กรุณาเข้าสู่ระบบด้วยบัญชี LINE' : 'แจ้งเตือนการเชื่อมต่อ'"></p>
                <p class="text-xs text-[#6B5B4E] mt-1 leading-relaxed" x-text="authError || 'ยืนยันบัญชี LINE เพื่อสำรองห้องพัก เช็กสถานะ และแนบสลิปโอนเงิน'"></p>
                <button
                    x-show="needsLogin"
                    type="button"
                    @click="loginWithLine()"
                    class="mt-3 w-full py-2.5 px-4 rounded-xl bg-[#06C755] hover:bg-[#05b34c] text-white text-sm font-semibold transition-colors"
                >
                    เข้าสู่ระบบด้วย LINE
                </button>
            </div>
        </div>

        {{-- TAB 1: จองห้องพัก (3 Dedicated Pages: Rooms List -> Room Detail & Form & Add-ons -> INVOICE Preview) --}}
        <main x-show="tab === 'book'" class="p-4 space-y-4 flex-1">
            {{-- PAGE 1: SELECT DATES & CHOOSE ROOM --}}
            <div x-show="bookingStep === 'rooms'" class="space-y-4">
                {{-- Date & Guests Filter Card --}}
                <section class="bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl p-4 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h1 class="font-luxury text-xl font-semibold text-[#241D18]">เลือกวันเข้าพัก</h1>
                        <span class="text-xs font-medium px-2.5 py-1 rounded-full bg-[#F5EDE2] text-[#8E633A] border border-[#E4D9CA]" x-text="nights + ' คืน'"></span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="liff-checkin" class="block text-[11px] font-medium text-[#6B5B4E] mb-1">เช็กอิน</label>
                            <input
                                id="liff-checkin"
                                type="date"
                                x-model="checkInDate"
                                :min="today"
                                @change="onDatesChanged()"
                                class="w-full rounded-xl border border-[#E4D9CA] bg-white px-3 py-2 text-sm text-[#241D18] focus:border-[#8E633A] focus:outline-none"
                            >
                        </div>
                        <div>
                            <label for="liff-checkout" class="block text-[11px] font-medium text-[#6B5B4E] mb-1">เช็กเอาต์</label>
                            <input
                                id="liff-checkout"
                                type="date"
                                x-model="checkOutDate"
                                :min="minCheckOutDate"
                                @change="onDatesChanged()"
                                class="w-full rounded-xl border border-[#E4D9CA] bg-white px-3 py-2 text-sm text-[#241D18] focus:border-[#8E633A] focus:outline-none"
                            >
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <span class="text-xs font-medium text-[#6B5B4E]">จำนวนผู้เข้าพัก</span>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="adjustGuests(-1)"
                                class="w-8 h-8 rounded-full border border-[#E4D9CA] bg-white text-[#241D18] font-semibold hover:bg-[#F5EDE2]"
                                aria-label="ลดจำนวนผู้เข้าพัก"
                            >−</button>
                            <span class="w-14 text-center text-sm font-semibold text-[#241D18]" x-text="guestsCount + ' ท่าน'"></span>
                            <button
                                type="button"
                                @click="adjustGuests(1)"
                                class="w-8 h-8 rounded-full border border-[#E4D9CA] bg-white text-[#241D18] font-semibold hover:bg-[#F5EDE2]"
                                aria-label="เพิ่มจำนวนผู้เข้าพัก"
                            >+</button>
                        </div>
                    </div>
                </section>

                {{-- Room Types Availability List --}}
                <section class="space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm font-semibold text-[#241D18]">เลือกประเภทห้องพัก</h2>
                        <span x-show="loadingAvailability" class="text-xs text-[#8E633A]">กำลังเช็กห้องว่าง...</span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="room in rooms" :key="room.id">
                            <article
                                @click="selectRoom(room)"
                                :class="!room.bookable ? 'opacity-65 cursor-not-allowed border-[#E4D9CA]' : 'cursor-pointer border-[#E4D9CA] hover:border-[#8E633A] active:scale-[0.99]'"
                                class="bg-[#FBF8F3] border rounded-2xl overflow-hidden shadow-sm transition-all"
                            >
                                <div class="relative h-44 bg-[#241D18]">
                                    <img :src="room.image_url" :alt="room.name" class="w-full h-full object-cover">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-black/20"></div>

                                    {{-- Real-time Availability Badge --}}
                                    <div class="absolute top-2.5 right-2.5">
                                        <span
                                            x-show="room.bookable"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-600/95 text-white shadow"
                                            x-text="'ว่าง ' + room.availability.available_units + ' ห้อง'"
                                        ></span>
                                        <span
                                            x-show="room.availability.state === 'available' && !room.fits_guests"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-600/95 text-white shadow"
                                            x-text="'รองรับสูงสุด ' + room.max_guests + ' ท่าน'"
                                        ></span>
                                        <span
                                            x-show="room.availability.state === 'full'"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-700/95 text-white shadow"
                                        >เต็มในช่วงวันที่เลือก</span>
                                        <span
                                            x-show="room.availability.state === 'maintenance' || room.availability.state === 'unconfigured'"
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-stone-700/95 text-white shadow"
                                        >ปิดปรับปรุง</span>
                                    </div>

                                    <div class="absolute bottom-2.5 left-3.5 right-3.5 flex items-end justify-between text-white">
                                        <div>
                                            <h3 class="font-luxury text-xl font-semibold leading-tight" x-text="room.name"></h3>
                                            <p class="text-[11px] text-white/85" x-text="(room.bed_type || 'เตียงมาตรฐาน') + ' • สูงสุด ' + room.max_guests + ' ท่าน' + (room.size_sqm ? ' • ' + room.size_sqm + ' ตร.ม.' : '')"></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="p-3.5 flex items-center justify-between gap-3">
                                    <div>
                                        <div class="flex items-baseline gap-1.5">
                                            <span class="text-base font-bold text-[#8E633A]" x-text="'฿' + formatMoney(room.price_per_night)"></span>
                                            <span class="text-xs text-[#6B5B4E]">/ คืน</span>
                                            <span
                                                x-show="room.compare_at_price && room.compare_at_price > room.price_per_night"
                                                class="text-xs text-[#6B5B4E]/70 line-through"
                                                x-text="'฿' + formatMoney(room.compare_at_price)"
                                            ></span>
                                        </div>
                                        <p class="text-[11px] text-[#6B5B4E]" x-text="'รวม ' + nights + ' คืน ฿' + formatMoney(room.estimated_total)"></p>
                                    </div>

                                    <button
                                        type="button"
                                        :disabled="!room.bookable"
                                        @click.stop="selectRoom(room)"
                                        :class="room.bookable ? 'bg-[#8E633A] text-white hover:bg-[#744E2A]' : 'bg-[#E4D9CA] text-[#6B5B4E] cursor-not-allowed'"
                                        class="px-4 py-2 rounded-xl text-xs font-semibold transition-colors shrink-0"
                                        x-text="room.bookable ? 'เลือกห้องพัก →' : 'ไม่ว่าง'"
                                    ></button>
                                </div>
                            </article>
                        </template>
                    </div>
                </section>
            </div>

            {{-- PAGE 2: FULL ROOM CARD + GUEST INFO + ADD-ONS IN UNIFIED FRAME --}}
            <section x-show="bookingStep === 'detail' && selectedRoom" x-cloak class="space-y-4">
                {{-- Top Back Bar --}}
                <div class="flex items-center justify-between">
                    <button
                        type="button"
                        @click="backToRoomList()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FBF8F3] border border-[#E4D9CA] text-xs font-semibold text-[#241D18] hover:border-[#8E633A]"
                    >
                        <span>← เลือกห้องอื่น</span>
                    </button>
                    <span class="text-[11px] font-medium text-[#8E633A]">ขั้นตอน 2 / 3</span>
                </div>

                {{-- Full Luxury Room Showcase Card --}}
                <article class="bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl overflow-hidden shadow-md">
                    <div class="relative h-56 bg-[#241D18]">
                        <img :src="selectedRoom?.image_url" :alt="selectedRoom?.name" class="w-full h-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-black/65 via-transparent to-black/15"></div>
                        <div class="absolute top-3 right-3">
                            <span
                                class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-600/95 text-white shadow"
                                x-text="'ว่าง ' + (selectedRoom?.availability?.available_units || 0) + ' ห้อง'"
                            ></span>
                        </div>
                        <div class="absolute bottom-3 left-4 right-4 text-white">
                            <p class="text-[10px] uppercase tracking-[0.18em] text-[#D6BE9B]">Aurelia Cove Suite</p>
                            <h2 class="font-luxury text-2xl font-semibold leading-tight mt-0.5" x-text="selectedRoom?.name"></h2>
                        </div>
                    </div>

                    <div class="p-4 space-y-3">
                        <p x-show="selectedRoom?.subtitle || selectedRoom?.description" class="text-xs text-[#6B5B4E] leading-relaxed" x-text="selectedRoom?.description || selectedRoom?.subtitle"></p>

                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            <span class="px-2.5 py-1 rounded-lg bg-[#F5EDE2] border border-[#E4D9CA] text-[#241D18]" x-text="selectedRoom?.bed_type || 'เตียงมาตรฐาน'"></span>
                            <span x-show="selectedRoom?.size_sqm" class="px-2.5 py-1 rounded-lg bg-[#F5EDE2] border border-[#E4D9CA] text-[#241D18]" x-text="selectedRoom?.size_sqm + ' ตร.ม.'"></span>
                            <span class="px-2.5 py-1 rounded-lg bg-[#F5EDE2] border border-[#E4D9CA] text-[#241D18]" x-text="'สูงสุด ' + (selectedRoom?.max_guests || 2) + ' ท่าน'"></span>
                        </div>

                        <div class="pt-3 border-t border-[#E4D9CA] flex items-center justify-between gap-2 text-xs">
                            <div>
                                <p class="text-[#6B5B4E]" x-text="checkInDate + ' – ' + checkOutDate"></p>
                                <p class="font-semibold text-[#241D18]" x-text="nights + ' คืน · ผู้เข้าพัก ' + guestsCount + ' ท่าน'"></p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-[#6B5B4E]" x-text="'฿' + formatMoney(selectedRoom?.price_per_night) + ' × ' + nights + ' คืน'"></p>
                                <p class="text-base font-bold text-[#8E633A] tabular-nums" x-text="'฿' + formatMoney(roomSubtotal)"></p>
                            </div>
                        </div>
                    </div>
                </article>

                <form @submit.prevent="goToInvoicePreview()" class="bg-[#FBF8F3] border border-[#8E633A] rounded-2xl p-4 shadow-md space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-[#241D18]">ข้อมูลผู้เข้าพัก</h3>
                            <span class="text-[11px] text-[#6B5B4E]" x-text="'ติดต่อ: ' + config.contactPhone"></span>
                        </div>

                        <div>
                            <label for="liff-name" class="block text-xs font-medium text-[#241D18] mb-1">ชื่อ–สกุลผู้เข้าพัก *</label>
                            <input
                                id="liff-name"
                                type="text"
                                required
                                maxlength="150"
                                x-model="customerName"
                                placeholder="กรอกชื่อ–สกุล"
                                class="w-full rounded-xl border border-[#E4D9CA] bg-white px-3.5 py-2.5 text-sm text-[#241D18] focus:border-[#8E633A] focus:outline-none"
                            >
                        </div>

                        <div>
                            <label for="liff-phone" class="block text-xs font-medium text-[#241D18] mb-1">เบอร์โทรศัพท์ติดต่อ *</label>
                            <input
                                id="liff-phone"
                                type="tel"
                                required
                                maxlength="40"
                                x-model="customerPhone"
                                placeholder="08X-XXX-XXXX"
                                class="w-full rounded-xl border border-[#E4D9CA] bg-white px-3.5 py-2.5 text-sm text-[#241D18] focus:border-[#8E633A] focus:outline-none"
                            >
                        </div>
                    </div>

                    <div x-show="addons.length > 0" class="pt-4 border-t border-[#E4D9CA] space-y-3">
                        <div>
                            <h3 class="text-sm font-semibold text-[#241D18]">บริการเสริมเพิ่มเติม (เลือกติ๊ก/ปรับจำนวน)</h3>
                            <p class="text-[11px] text-[#6B5B4E]">ราคาคิดตามจริงจากระบบและสรุปให้ตรวจในหน้าถัดไป</p>
                        </div>

                        <div class="space-y-2.5">
                            <template x-for="addon in addons" :key="addon.id">
                                <div
                                    :class="addonQty(addon.id) > 0 ? 'border-[#8E633A] bg-[#F5EDE2]/80' : 'border-[#E4D9CA] bg-white'"
                                    class="rounded-xl border p-3 flex items-center justify-between gap-3 transition-colors"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-10 h-10 rounded-xl bg-[#F5EDE2] border border-[#E4D9CA] text-[#8E633A] inline-flex items-center justify-center shrink-0">
                                            @foreach (['bed', 'cloche', 'sparkles', 'plane', 'lotus', 'palm', 'sun', 'diamond', 'clock'] as $addonIcon)
                                                <x-icon :name="$addonIcon" x-show="addon.icon === '{{ $addonIcon }}'" class="w-5 h-5" stroke="1.3" />
                                            @endforeach
                                            <x-icon name="tag" x-show="!['bed','cloche','sparkles','plane','lotus','palm','sun','diamond','clock'].includes(addon.icon)" class="w-5 h-5" stroke="1.3" />
                                        </span>

                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-[#241D18] truncate" x-text="addon.name"></p>
                                            <p x-show="addon.description" class="text-[11px] text-[#6B5B4E] line-clamp-1" x-text="addon.description"></p>
                                            <p class="text-[11px] font-semibold text-[#8E633A] mt-0.5">
                                                <span x-text="'+฿' + formatMoney(addon.price) + ' / ' + addon.charge_type_label"></span>
                                                <span
                                                    x-show="addon.charge_type === 'per_night' && nights > 1"
                                                    class="text-[#6B5B4E] font-normal"
                                                    x-text="' (' + nights + ' คืน = ฿' + formatMoney(addonUnitTotal(addon)) + ')'"
                                                ></span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <button
                                            type="button"
                                            @click="adjustAddon(addon, -1)"
                                            class="w-7 h-7 rounded-lg border border-[#E4D9CA] bg-[#FBF8F3] text-[#241D18] font-semibold text-xs hover:bg-[#E4D9CA]/40"
                                            aria-label="ลดจำนวนบริการเสริม"
                                        >−</button>
                                        <span class="w-6 text-center text-xs font-bold text-[#241D18] tabular-nums" x-text="addonQty(addon.id)"></span>
                                        <button
                                            type="button"
                                            @click="adjustAddon(addon, 1)"
                                            class="w-7 h-7 rounded-lg border border-[#8E633A] bg-[#8E633A] text-white font-semibold text-xs hover:bg-[#744E2A]"
                                            aria-label="เพิ่มจำนวนบริการเสริม"
                                        >+</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Live Total & Proceed to Invoice Button --}}
                    <div class="pt-3 border-t border-dashed border-[#8E633A]/40 space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-[#6B5B4E]">รวมค่าห้อง + บริการเสริม</span>
                            <span class="text-lg font-bold text-[#8E633A] tabular-nums" x-text="'฿' + formatMoney(estimatedTotal)"></span>
                        </div>
                        <button
                            type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#8E633A] hover:bg-[#744E2A] text-white text-sm font-semibold shadow-sm transition-colors"
                            x-text="'ตรวจสอบใบแจ้งยอด (INVOICE) • ฿' + formatMoney(estimatedTotal) + ' →'"
                        ></button>
                    </div>
                </form>
            </section>

            {{-- PAGE 3: INVOICE PREVIEW SHEET (Step 3 / 3 Before Locking Hold) --}}
            <section x-show="bookingStep === 'invoice' && selectedRoom" x-cloak class="space-y-4">
                <div class="flex items-center justify-between">
                    <button
                        type="button"
                        :disabled="submittingBooking"
                        @click="setBookingStep('detail')"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#FBF8F3] border border-[#E4D9CA] text-xs font-semibold text-[#241D18] hover:border-[#8E633A]"
                    >
                        <span>← กลับไปแก้ไข</span>
                    </button>
                    <span class="text-[11px] font-medium text-[#8E633A]">ขั้นตอน 3 / 3</span>
                </div>

                <div class="bg-[#FBF8F3] border border-[#8E633A] rounded-2xl p-5 shadow-md space-y-4">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#E4D9CA]">
                        <div>
                            <p class="text-[10px] uppercase tracking-[0.2em] text-[#8E633A] font-semibold">INVOICE PREVIEW</p>
                            <h2 class="font-luxury text-2xl font-semibold text-[#241D18] mt-0.5">ตรวจสอบใบแจ้งยอดก่อนจอง</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#F5EDE2] border border-[#E4D9CA] text-[11px] font-semibold text-[#8E633A]">Aurelia Cove</span>
                    </div>

                    {{-- Guest & Stay Details --}}
                    <div class="grid grid-cols-2 gap-3 pb-3 border-b border-[#E4D9CA] text-xs">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider text-[#6B5B4E]">ผู้เข้าพัก</p>
                            <p class="font-semibold text-[#241D18] mt-0.5" x-text="customerName"></p>
                            <p class="text-[#6B5B4E]" x-text="'โทร. ' + customerPhone"></p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] uppercase tracking-wider text-[#6B5B4E]">วันเข้าพัก</p>
                            <p class="font-semibold text-[#241D18] mt-0.5" x-text="checkInDate + ' – ' + checkOutDate"></p>
                            <p class="text-[#6B5B4E]" x-text="nights + ' คืน · ' + guestsCount + ' ท่าน'"></p>
                        </div>
                    </div>

                    {{-- Itemized Lines --}}
                    <div class="space-y-2.5 text-xs">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-semibold text-[#241D18]" x-text="'ค่าห้องพัก: ' + (selectedRoom?.name || '')"></p>
                                <p class="text-[11px] text-[#6B5B4E]" x-text="'฿' + formatMoney(selectedRoom?.price_per_night) + ' × ' + nights + ' คืน'"></p>
                            </div>
                            <span class="font-semibold text-[#241D18] tabular-nums" x-text="'฿' + formatMoney(roomSubtotal)"></span>
                        </div>

                        <template x-for="item in selectedAddonRows()" :key="item.addon_id">
                            <div class="flex items-start justify-between gap-2 pt-2 border-t border-[#E4D9CA]/60">
                                <div>
                                    <p class="font-medium text-[#241D18]" x-text="'(+) ' + item.name"></p>
                                    <p class="text-[11px] text-[#6B5B4E]" x-text="'฿' + formatMoney(item.price) + ' × ' + item.quantity + (item.nights_multiplier > 1 ? ' × ' + item.nights_multiplier + ' คืน' : '')"></p>
                                </div>
                                <span class="font-semibold text-[#8E633A] tabular-nums" x-text="'+฿' + formatMoney(item.line_total)"></span>
                            </div>
                        </template>
                    </div>

                    {{-- Grand Total & 30-Min Rule --}}
                    <div class="pt-3 border-t border-dashed border-[#8E633A]/45 space-y-2">
                        <div class="flex items-center justify-between text-base font-bold text-[#241D18]">
                            <span>ยอดชำระสุทธิ</span>
                            <span class="text-xl text-[#8E633A] tabular-nums" x-text="'฿' + formatMoney(estimatedTotal)"></span>
                        </div>

                        <div class="rounded-xl bg-[#F5EDE2] border border-[#E4D9CA] px-3 py-2 text-xs text-[#6B5B4E] space-y-1">
                            <p>หลังกด <strong>ตกลง</strong> ระบบจะล็อกเลขห้องว่างและกันสิทธิ์ให้ <strong class="text-[#241D18]" x-text="config.holdMinutes + ' นาที'"></strong> เพื่อโอนเงินและแนบสลิป</p>
                            <p class="text-[11px]" x-text="'📞 ติดต่อโรงแรม: ' + config.contactPhone"></p>
                        </div>
                    </div>

                    {{-- Dual Action Buttons: Back / Confirm --}}
                    <div class="grid grid-cols-5 gap-2.5 pt-1">
                        <button
                            type="button"
                            :disabled="submittingBooking"
                            @click="setBookingStep('detail')"
                            class="col-span-2 py-3 px-3 rounded-xl border border-[#8E633A]/50 bg-white hover:bg-[#F5EDE2] text-[#241D18] text-xs font-semibold transition-colors"
                        >
                            ← ย้อนกลับ
                        </button>
                        <button
                            type="button"
                            :disabled="submittingBooking"
                            @click="submitBooking()"
                            class="col-span-3 py-3 px-4 rounded-xl bg-[#8E633A] hover:bg-[#744E2A] disabled:opacity-50 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors"
                            x-text="submittingBooking ? 'กำลังสำรองห้องพัก...' : ('ตกลง ยืนยันจอง • ฿' + formatMoney(estimatedTotal))"
                        ></button>
                    </div>
                </div>
            </section>
        </main>

        {{-- TAB 2: การจองของฉัน / แนบสลิป --}}
        <main x-show="tab === 'bookings'" x-cloak class="p-4 space-y-4 flex-1">
            {{-- Hidden Single Slip File Picker --}}
            <input
                type="file"
                x-ref="slipInput"
                accept="image/jpeg,image/png,image/webp"
                class="hidden"
                @change="handleSlipFileSelected($event)"
            >

            {{-- Hotel Bank Transfer Accounts --}}
            <section class="bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl p-4 shadow-sm space-y-2.5">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-[#241D18]">บัญชีสำหรับโอนเงินค่าห้องพัก</h2>
                    <span class="text-[11px] text-[#8E633A] font-medium">Aurelia Cove</span>
                </div>

                <template x-if="bankAccounts.length === 0">
                    <p class="text-xs text-[#6B5B4E]">ยังไม่มีข้อมูลบัญชีรับโอนในระบบ กรุณาติดต่อเจ้าหน้าที่ก่อนโอนเงิน</p>
                </template>

                <div class="space-y-2">
                    <template x-for="acc in bankAccounts" :key="acc.id">
                        <div class="rounded-xl bg-[#F5EDE2]/80 border border-[#E4D9CA] p-3 flex items-center justify-between gap-2.5">
                            <div class="flex items-center gap-3 min-w-0">
                                <template x-if="acc.logo_url">
                                    <img :src="acc.logo_url" :alt="acc.bank_name" class="w-11 h-11 rounded-xl object-contain bg-white border border-[#E4D9CA] p-1 shrink-0 shadow-xs">
                                </template>
                                <template x-if="!acc.logo_url">
                                    <span class="w-11 h-11 rounded-xl bg-[#241D18] text-[#D6BE9B] text-xs font-bold inline-flex items-center justify-center shrink-0" x-text="(acc.bank_code || 'BK').slice(0, 4)"></span>
                                </template>

                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-semibold text-[#241D18] truncate" x-text="acc.bank_name"></span>
                                        <span x-show="acc.is_promptpay" class="px-1.5 py-0.5 rounded bg-[#8E633A]/15 text-[#8E633A] text-[10px] font-semibold shrink-0">พร้อมเพย์</span>
                                    </div>
                                    <p class="text-xs text-[#6B5B4E] truncate" x-text="acc.account_name_th"></p>
                                    <p class="font-mono text-sm font-bold text-[#241D18] tracking-wide mt-0.5" x-text="acc.account_number"></p>
                                </div>
                            </div>

                            <button
                                type="button"
                                @click="copyBankNumber(acc)"
                                class="shrink-0 px-3 py-1.5 rounded-lg border border-[#8E633A]/40 bg-white text-xs font-semibold text-[#8E633A] hover:bg-[#8E633A] hover:text-white transition-colors"
                                x-text="copiedAccountId === acc.id ? 'คัดลอกแล้ว ✓' : 'คัดลอกเลขบัญชี'"
                            ></button>
                        </div>
                    </template>
                </div>
            </section>

            {{-- Bookings List --}}
            <section class="space-y-3">
                <div class="flex items-center justify-between px-1">
                    <h2 class="text-sm font-semibold text-[#241D18]">รายการจองของคุณ</h2>
                    <button type="button" @click="refreshSession()" class="text-xs font-medium text-[#8E633A] hover:underline">รีเฟรช</button>
                </div>

                {{-- Sub-tabs: กำลังดำเนินการ vs ประวัติการจองเก่า --}}
                <div x-show="bookings.length > 0" class="grid grid-cols-2 gap-1.5 bg-[#EFE4D6] p-1 rounded-xl border border-[#E4D9CA]">
                    <button
                        type="button"
                        @click="bookingFilter = 'active'"
                        :class="bookingFilter === 'active' ? 'bg-[#FBF8F3] text-[#241D18] shadow-sm border-[#8E633A]/30' : 'border-transparent text-[#6B5B4E] hover:text-[#241D18]'"
                        class="py-2 px-3 rounded-lg border text-xs font-semibold transition-all flex items-center justify-center gap-1.5"
                    >
                        <span>กำลังดำเนินการ</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                            :class="bookingFilter === 'active' ? 'bg-[#8E633A] text-white' : 'bg-[#E4D9CA] text-[#241D18]'"
                            x-text="activeBookings.length"
                        ></span>
                    </button>
                    <button
                        type="button"
                        @click="bookingFilter = 'history'"
                        :class="bookingFilter === 'history' ? 'bg-[#FBF8F3] text-[#241D18] shadow-sm border-[#8E633A]/30' : 'border-transparent text-[#6B5B4E] hover:text-[#241D18]'"
                        class="py-2 px-3 rounded-lg border text-xs font-semibold transition-all flex items-center justify-center gap-1.5"
                    >
                        <span>ประวัติการจองเก่า</span>
                        <span
                            class="px-1.5 py-0.5 rounded-full text-[10px] font-bold tabular-nums"
                            :class="bookingFilter === 'history' ? 'bg-[#8E633A] text-white' : 'bg-[#E4D9CA] text-[#241D18]'"
                            x-text="pastBookings.length"
                        ></span>
                    </button>
                </div>

                <template x-if="!loadingSession && bookings.length === 0">
                    <div class="bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl p-6 text-center space-y-2">
                        <p class="text-sm font-medium text-[#241D18]">ยังไม่มีรายการจอง</p>
                        <p class="text-xs text-[#6B5B4E]">เลือกวันเข้าพักและห้องที่ต้องการในแท็บจองห้องพักได้เลย</p>
                        <button
                            type="button"
                            @click="switchTab('book')"
                            class="mt-2 px-4 py-2 rounded-xl bg-[#8E633A] text-white text-xs font-semibold"
                        >
                            ไปหน้าจองห้องพัก
                        </button>
                    </div>
                </template>

                <template x-if="!loadingSession && bookings.length > 0 && filteredBookings.length === 0">
                    <div class="bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl p-5 text-center space-y-2">
                        <p class="text-xs font-medium text-[#6B5B4E]" x-text="bookingFilter === 'active' ? 'ไม่มีรายการจองที่กำลังดำเนินการ' : 'ยังไม่มีประวัติการจองเก่า'"></p>
                        <button
                            type="button"
                            @click="bookingFilter === 'active' ? (pastBookings.length > 0 ? bookingFilter = 'history' : switchTab('book')) : (bookingFilter = 'active')"
                            class="px-3.5 py-1.5 rounded-xl border border-[#8E633A]/40 bg-white text-xs font-semibold text-[#8E633A] hover:bg-[#F5EDE2]"
                            x-text="bookingFilter === 'active' ? (pastBookings.length > 0 ? 'ดูประวัติการจองเก่า' : 'ไปหน้าจองห้องพัก') : 'กลับไปดูรายการปัจจุบัน'"
                        ></button>
                    </div>
                </template>

                <div class="space-y-3">
                    <template x-for="b in filteredBookings" :key="b.id">
                        <article class="bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl p-4 shadow-sm space-y-3">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <img :src="b.room_image_url" :alt="b.room_name" class="w-14 h-14 rounded-xl object-cover shrink-0 border border-[#E4D9CA]">
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-mono text-[#8E633A] font-semibold" x-text="b.booking_code"></p>
                                        <h3 class="text-sm font-semibold text-[#241D18] truncate" x-text="b.room_name + (b.room_number ? ' (ห้อง ' + b.room_number + ')' : '')"></h3>
                                        <p class="text-xs text-[#6B5B4E]" x-text="b.check_in_label + ' – ' + b.check_out_label + ' (' + b.nights + ' คืน)'"></p>
                                    </div>
                                </div>

                                <span
                                    :class="{
                                        'bg-amber-100 text-amber-800 border-amber-200': Number(b.booking_status) === 0,
                                        'bg-emerald-100 text-emerald-800 border-emerald-200': Number(b.booking_status) === 1 || Number(b.booking_status) === 2,
                                        'bg-stone-100 text-stone-700 border-stone-200': Number(b.booking_status) === 3,
                                        'bg-rose-100 text-rose-800 border-rose-200': Number(b.booking_status) === 4,
                                    }"
                                    class="shrink-0 px-2.5 py-0.5 rounded-full border text-[11px] font-semibold"
                                    x-text="b.booking_status_label"
                                ></span>
                            </div>

                            {{-- 30-Min Countdown Timer --}}
                            <div
                                x-show="formatCountdown(b)"
                                class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-xs font-semibold text-amber-900 flex items-center justify-between"
                            >
                                <span x-text="formatCountdown(b)"></span>
                                <span x-text="'หมดเขต ' + (b.expires_at_label || '')"></span>
                            </div>

                            {{-- Itemized Invoice Breakdown (Room + Add-ons + Damage/Cleaning + Discount) --}}
                            <div class="rounded-xl bg-[#F5EDE2]/75 border border-[#E4D9CA] p-3 space-y-2 text-xs">
                                <div class="flex items-center justify-between text-[10px] font-semibold uppercase tracking-wider text-[#8E633A]">
                                    <span>ใบแจ้งยอด (INVOICE)</span>
                                    <span x-text="b.payment_status_label"></span>
                                </div>

                                <div class="space-y-1.5 border-t border-[#E4D9CA] pt-2">
                                    <div class="flex items-center justify-between gap-2 text-[#241D18]">
                                        <span x-text="'ค่าห้องพัก (฿' + formatMoney(b.price_per_night) + ' × ' + b.nights + ' คืน)'"></span>
                                        <span class="font-medium tabular-nums" x-text="'฿' + formatMoney(b.subtotal)"></span>
                                    </div>

                                    <template x-for="ch in (b.charges || [])" :key="ch.id">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <span
                                                    :class="ch.category === 'damage' ? 'text-rose-700 font-semibold' : 'text-[#241D18]'"
                                                    x-text="(ch.category === 'damage' ? '(+) ค่าเสียหาย: ' : '(+) ') + ch.title + (ch.nights_multiplier > 1 ? ' (' + ch.quantity + ' × ' + ch.nights_multiplier + ' คืน)' : (ch.quantity > 1 ? ' × ' + ch.quantity : ''))"
                                                ></span>
                                                <button
                                                    x-show="ch.has_evidence"
                                                    type="button"
                                                    :disabled="evidenceLoading"
                                                    @click="openChargeEvidence(ch)"
                                                    class="ml-1.5 px-1.5 py-0.5 rounded bg-white border border-[#E4D9CA] text-[10px] font-medium text-[#8E633A] hover:bg-[#F5EDE2]"
                                                >ดูรูปหลักฐาน</button>
                                            </div>
                                            <span
                                                class="font-medium tabular-nums shrink-0"
                                                :class="ch.category === 'damage' ? 'text-rose-700' : 'text-[#241D18]'"
                                                x-text="'+฿' + formatMoney(ch.total_price)"
                                            ></span>
                                        </div>
                                    </template>

                                    <div x-show="b.discount_amount > 0" class="flex items-center justify-between text-emerald-700">
                                        <span>ส่วนลดพิเศษ</span>
                                        <span class="font-medium tabular-nums" x-text="'-฿' + formatMoney(b.discount_amount)"></span>
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-dashed border-[#8E633A]/35 text-center">
                                    <div>
                                        <p class="text-[10px] text-[#6B5B4E]">ยอดรวม</p>
                                        <p class="font-semibold text-[#241D18] tabular-nums" x-text="'฿' + formatMoney(b.total_amount)"></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-[#6B5B4E]">ชำระแล้ว</p>
                                        <p class="font-semibold text-emerald-700 tabular-nums" x-text="'฿' + formatMoney(b.paid_amount)"></p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-[#6B5B4E]">คงเหลือต้องโอน</p>
                                        <p class="font-bold tabular-nums" :class="b.remaining_amount > 0 ? 'text-[#8E633A]' : 'text-emerald-700'" x-text="'฿' + formatMoney(b.remaining_amount)"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- Latest Payment / Cancel Feedback --}}
                            <div
                                x-show="b.latest_payment"
                                class="rounded-xl px-3 py-2 text-xs border"
                                :class="{
                                    'bg-amber-50 border-amber-200 text-amber-900': b.latest_payment?.status === 1,
                                    'bg-emerald-50 border-emerald-200 text-emerald-900': b.latest_payment?.status === 2,
                                    'bg-rose-50 border-rose-200 text-rose-900': b.latest_payment?.status === 3 || b.latest_payment?.status === 0,
                                }"
                            >
                                <span class="font-semibold" x-text="'สถานะสลิป: ' + (b.latest_payment?.status_label || '')"></span>
                                <span x-show="b.latest_payment?.reject_reason" x-text="' — ' + b.latest_payment?.reject_reason"></span>
                            </div>

                            <div
                                x-show="Number(b.booking_status) === 4 && b.cancel_reason"
                                class="rounded-xl bg-rose-50 border border-rose-200 px-3 py-2 text-xs text-rose-800"
                                x-text="'เหตุผลยกเลิก: ' + b.cancel_reason"
                            ></div>

                            {{-- Action Buttons --}}
                            <div class="flex flex-wrap gap-2 pt-1">
                                <button
                                    x-show="b.can_upload_slip"
                                    type="button"
                                    :disabled="uploadingBookingId === b.id"
                                    @click="triggerSlipUpload(b.id)"
                                    class="flex-1 min-w-[140px] py-2 px-3 rounded-xl bg-[#8E633A] hover:bg-[#744E2A] disabled:opacity-50 text-white text-xs font-semibold transition-colors"
                                    x-text="uploadingBookingId === b.id ? 'กำลังอัปโหลดสลิป...' : 'แนบสลิปโอนเงิน'"
                                >
                                </button>

                                <button
                                    x-show="Number(b.booking_status) !== 4 && Number(b.booking_status) !== 3"
                                    type="button"
                                    @click="callHotel()"
                                    class="flex-1 min-w-[140px] py-2 px-3 rounded-xl border border-[#8E633A]/50 bg-white hover:bg-[#F5EDE2] text-[#241D18] text-xs font-semibold transition-colors"
                                    x-text="'โทรติดต่อโรงแรม (' + config.contactPhone + ')'"
                                >
                                </button>

                                <button
                                    x-show="b.can_self_cancel"
                                    type="button"
                                    :disabled="cancellingBookingId === b.id"
                                    @click="cancelBooking(b)"
                                    class="py-2 px-3 rounded-xl border border-rose-300 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors"
                                    x-text="cancellingBookingId === b.id ? 'กำลังยกเลิก...' : 'ยกเลิกการจอง'"
                                >
                                </button>
                            </div>
                        </article>
                    </template>
                </div>
            </section>
        </main>

        {{-- Private Evidence Image Lightbox --}}
        <div
            x-show="evidenceLightboxUrl"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm"
            @click.self="closeEvidenceLightbox()"
        >
            <div class="relative max-w-md w-full bg-[#FBF8F3] rounded-2xl p-3 border border-[#E4D9CA] shadow-2xl space-y-2">
                <div class="flex items-center justify-between px-1">
                    <span class="text-xs font-semibold text-[#241D18]">รูปหลักฐานรายการเพิ่มเติม</span>
                    <button type="button" @click="closeEvidenceLightbox()" class="px-2.5 py-1 rounded-lg bg-[#E4D9CA]/60 text-xs font-semibold text-[#241D18]">ปิด ✕</button>
                </div>
                <img :src="evidenceLightboxUrl" alt="หลักฐาน" class="w-full max-h-[75vh] object-contain rounded-xl border border-[#E4D9CA]">
            </div>
        </div>
    </div>
</body>
</html>
