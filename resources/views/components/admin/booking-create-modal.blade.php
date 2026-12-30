@props(['rooms', 'addons' => collect()])

{{-- CREATE BOOKING / BLOCK MAINTENANCE MODAL (Opened from + สร้างใบจอง หรือ + บนปฏิทิน, ส่งแบบ AJAX) --}}
<div
    x-show="createModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
    @click.self="createModal = false"
>
    <div class="w-full max-w-2xl rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-white/[0.07] flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <h2 class="text-base font-medium text-white" x-text="createMode === 'block' ? 'บล็อกวันปิดซ่อมรายเลขห้อง' : 'สร้างใบจองห้องพักใหม่'"></h2>
                <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                    <button
                        type="button"
                        @click="createMode = 'booking'; createError = ''"
                        :class="createMode === 'booking' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3 py-1 rounded-lg text-xs font-medium transition-colors"
                    >สร้างใบจอง</button>
                    <button
                        type="button"
                        @click="createMode = 'block'; createError = ''"
                        :class="createMode === 'block' ? 'bg-rose-500/20 text-rose-300' : 'text-[#8E8E9E] hover:text-white'"
                        class="px-3 py-1 rounded-lg text-xs font-medium transition-colors"
                    >บล็อกวันปิดซ่อม</button>
                </div>
            </div>
            <button type="button" @click="createModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white">
                <x-icon name="close" class="w-5 h-5" stroke="1.5" />
            </button>
        </div>

        <div x-show="createError" x-cloak class="mx-6 mt-4 px-4 py-2.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-xs text-rose-300" x-text="createError"></div>

        {{-- Form 1: สร้างใบจอง --}}
        <form x-show="createMode === 'booking'" method="POST" action="{{ route('admin.bookings.store') }}" @submit.prevent="submitCreateOrBlockAjax($event)" class="p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">ประเภทห้องพัก *</label>
                    <select name="room_id" x-model="createForm.room_id" @change="onCreateRoomChange()" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        <template x-for="r in rooms" :key="r.id">
                            <option :value="r.id" x-text="r.name + ' (฿' + r.price_per_night.toLocaleString() + '/คืน · สูงสุด ' + r.max_guests + ' ท่าน)'"></option>
                        </template>
                    </select>
                </div>
                <div>
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <label class="text-xs text-[#C8C8D4] whitespace-nowrap">เลขห้อง *</label>
                        <button
                            type="button"
                            @click="openCreateUnitCalendar()"
                            class="inline-flex items-center gap-1 text-[11px] text-[#C4B5FD] hover:text-white underline whitespace-nowrap shrink-0"
                        >📅 เช็กห้องพัก</button>
                    </div>
                    <select name="room_unit_id" x-model="createForm.room_unit_id" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        <option value="">-- เลือกเลขห้อง --</option>
                        <template x-for="u in selectedRoomUnits()" :key="u.id">
                            <option :value="u.id" :disabled="u.status === 0" x-text="'ห้อง ' + u.room_number + (u.status === 0 ? ' (ปิดซ่อม)' : '')"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">วันเช็กอิน *</label>
                    <input type="date" name="check_in_date" :min="todayDate" x-model="createForm.check_in_date" @change="syncCreateCheckOutMin()" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">วันเช็กเอาต์ *</label>
                    <input type="date" name="check_out_date" :min="createForm.check_in_date || todayDate" x-model="createForm.check_out_date" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">
                        ผู้เข้าพัก (สูงสุด <span x-text="selectedRoomMaxGuests()"></span> ท่าน) *
                    </label>
                    <input type="number" min="1" :max="selectedRoomMaxGuests()" name="guests_count" x-model="createForm.guests_count" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs text-[#C8C8D4] mb-1">ชื่อ-นามสกุลผู้จอง *</label>
                    <input type="text" name="customer_name" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">เบอร์โทร</label>
                    <input type="text" name="customer_phone" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">ช่องทางการจอง</label>
                    <select name="source" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        <option value="walk_in">Walk-in (หน้าร้าน)</option>
                        <option value="phone">โทรศัพท์</option>
                        <option value="admin">แอดมินคีย์เอง</option>
                        <option value="line">LINE OA</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">สถานะเริ่มต้น</label>
                    <select name="booking_status" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        <option value="0">รอยืนยัน (Pending)</option>
                        <option value="1">ยืนยันแล้ว (Confirmed)</option>
                        <option value="2">เช็กอินทันที (Walk-in)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">ส่วนลดพิเศษ (บาท)</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" x-model="createForm.discount_amount" placeholder="0" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
            </div>

            <div>
                <label class="block text-xs text-[#C8C8D4] mb-1">หมายเหตุเพิ่มเติม</label>
                <textarea name="note" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
            </div>

            {{-- Optional Add-ons Selection (Walk-in / Admin) --}}
            <div x-show="addons.length > 0" class="space-y-2">
                <p class="text-xs text-[#C8C8D4]">บริการเสริมเพิ่มเติม (ไม่บังคับ)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-36 overflow-y-auto pr-1">
                    <template x-for="addon in addons" :key="addon.id">
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-[#0E0E13] border text-xs" :class="createAddonQty(addon.id) > 0 ? 'border-[#A78BFA]/50 bg-[#A78BFA]/10' : 'border-white/[0.08]'">
                            <div class="min-w-0">
                                <p class="font-medium text-white truncate" x-text="addon.name"></p>
                                <p class="text-[10px] text-[#8E8E9E]" x-text="'฿' + Number(addon.price).toLocaleString() + ' / ' + addon.charge_type_label"></p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button" @click="adjustCreateAddon(addon, -1)" class="w-6 h-6 rounded-md bg-white/[0.08] hover:bg-white/[0.15] text-white font-semibold">−</button>
                                <span class="w-5 text-center font-semibold text-white tabular-nums" x-text="createAddonQty(addon.id)"></span>
                                <button type="button" @click="adjustCreateAddon(addon, 1)" class="w-6 h-6 rounded-md bg-[#A78BFA]/25 hover:bg-[#A78BFA]/40 text-[#DDD6FE] font-semibold">+</button>
                            </div>
                        </div>
                    </template>
                </div>
                <template x-for="(row, idx) in selectedCreateAddonRows()" :key="row.addon_id">
                    <div>
                        <input type="hidden" :name="'addons[' + idx + '][addon_id]'" :value="row.addon_id">
                        <input type="hidden" :name="'addons[' + idx + '][quantity]'" :value="row.quantity">
                    </div>
                </template>
            </div>

            <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-[#A78BFA]/25 flex items-center justify-between text-xs">
                <span class="text-[#C8C8D4]" x-text="'สรุปเบื้องต้น (' + estimateNights() + ' คืน)'"></span>
                <span class="text-base font-semibold text-[#DDD6FE] tabular-nums" x-text="formatBaht(estimateTotal())"></span>
            </div>

            <div class="pt-2 border-t border-white/[0.07] flex justify-end gap-2.5">
                <button type="button" @click="createModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4]">ยกเลิก</button>
                <button type="submit" :disabled="ajaxBusy" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold">
                    <span x-text="ajaxBusy ? 'กำลังสร้าง...' : 'สร้างใบจอง'"></span>
                </button>
            </div>
        </form>

        {{-- Form 2: บล็อกวันปิดซ่อมสำหรับเลขห้องนี้ --}}
        <form x-show="createMode === 'block'" x-cloak method="POST" action="{{ route('admin.bookings.blocks.store') }}" @submit.prevent="submitCreateOrBlockAjax($event)" class="p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-xs text-[#C8C8D4] mb-1">เลือกเลขห้องที่จะบล็อก *</label>
                <select name="room_unit_id" x-model="createForm.room_unit_id" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-rose-400 focus:ring-0">
                    <option value="" disabled>-- เลือกเลขห้อง --</option>
                    @foreach ($rooms as $r)
                        <optgroup label="{{ $r->name }}">
                            @foreach ($r->units as $u)
                                <option value="{{ $u->id }}">ห้อง {{ $u->room_number }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">เริ่มปิดซ่อมวันที่ *</label>
                    <input type="date" name="start_date" :min="todayDate" x-model="createForm.check_in_date" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-rose-400 focus:ring-0">
                </div>
                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1">เปิดใช้งานอีกครั้งวันที่ *</label>
                    <input type="date" name="end_date" :min="createForm.check_in_date || todayDate" x-model="createForm.check_out_date" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-rose-400 focus:ring-0">
                </div>
            </div>
            <div>
                <label class="block text-xs text-[#C8C8D4] mb-1">เหตุผลการปิดซ่อม / บล็อกห้อง</label>
                <input type="text" name="reason" placeholder="ล้างแอร์ / ซ่อมท่อน้ำ / เก็บงานสี" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-rose-400 focus:ring-0">
            </div>
            <div class="pt-2 border-t border-white/[0.07] flex justify-end gap-2">
                <button type="button" @click="createModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs text-[#C8C8D4]">ยกเลิก</button>
                <button type="submit" :disabled="ajaxBusy" class="px-5 py-2 rounded-xl bg-rose-500 hover:bg-rose-400 disabled:opacity-50 text-white text-xs font-semibold">
                    <span x-text="ajaxBusy ? 'กำลังบันทึก...' : 'บันทึกบล็อกวันปิดซ่อม'"></span>
                </button>
            </div>
        </form>
    </div>
</div>
