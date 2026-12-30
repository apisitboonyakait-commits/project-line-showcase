{{-- MODAL: ปฏิทินวันว่าง–ไม่ว่างรายเดือนของแต่ละเลขห้อง (เปิดจากการ์ดรายห้องหรือ Modal สร้างใบจอง) --}}
<div
    x-show="unitCalendarModal"
    x-cloak
    class="fixed inset-0 z-[55] flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
    @click.self="unitCalendarModal = false"
>
    <div class="w-full max-w-3xl max-h-[92vh] rounded-2xl bg-[#13131A] border border-white/[0.12] shadow-2xl flex flex-col overflow-hidden">
        {{-- Modal Header --}}
        <div class="px-5 py-4 border-b border-white/[0.08] flex items-center justify-between gap-3 bg-[#161620]">
            <div>
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="px-2.5 py-0.5 rounded-md bg-[#A78BFA]/20 text-[#DDD6FE] text-xs font-bold" x-text="'ห้อง ' + (unitCalendarData?.room_number || '-')"></span>
                    <h3 class="text-sm sm:text-base font-semibold text-white" x-text="unitCalendarData?.room_name || 'ปฏิทินวันว่าง'"></h3>
                </div>
                <p class="text-[11px] text-[#9D9DAE] mt-0.5">
                    คลิกวันที่สีเขียวเพื่อเลือก <strong class="text-white">วันเช็กอิน &rarr; วันเช็กเอาต์</strong> ได้ทันที (สีแดงคือวันที่มีผู้เข้าพักหรือปิดซ่อมแล้ว)
                </p>
            </div>
            <button type="button" @click="unitCalendarModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                <x-icon name="close" class="w-5 h-5" stroke="1.5" />
            </button>
        </div>

        {{-- Unit Switcher Tabs + Month Nav --}}
        <div class="px-5 py-3 border-b border-white/[0.06] flex flex-wrap items-center justify-between gap-3 bg-[#101017]">
            {{-- สลับเลขห้องภายในประเภทเดียวกัน --}}
            <div class="flex items-center gap-1.5 flex-wrap">
                <template x-for="u in unitCalendarSiblingUnits()" :key="u.id">
                    <button
                        type="button"
                        @click="loadUnitCalendar(u.id, unitCalendarData?.month)"
                        :class="String(u.id) === String(unitCalendarData?.unit_id)
                            ? 'bg-[#A78BFA] text-[#0B0B0F] font-semibold'
                            : 'bg-white/[0.05] text-[#C8C8D4] hover:bg-white/[0.12]'"
                        class="px-2.5 py-1 rounded-lg text-xs transition-colors"
                        x-text="'ห้อง ' + u.room_number + (u.status === 0 ? ' (ซ่อม)' : '')"
                    ></button>
                </template>
            </div>

            {{-- Month Controls --}}
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="loadUnitCalendar(unitCalendarData.unit_id, unitCalendarData.prev_month)"
                    :disabled="unitCalendarLoading || !unitCalendarData"
                    class="px-2.5 py-1 rounded-lg bg-white/[0.06] hover:bg-white/[0.14] text-xs text-white transition-colors"
                >&lsaquo; เดือนก่อน</button>
                <span class="text-xs sm:text-sm font-semibold text-white min-w-[120px] text-center" x-text="unitCalendarData?.month_label || '...'"></span>
                <button
                    type="button"
                    @click="loadUnitCalendar(unitCalendarData.unit_id, unitCalendarData.next_month)"
                    :disabled="unitCalendarLoading || !unitCalendarData"
                    class="px-2.5 py-1 rounded-lg bg-white/[0.06] hover:bg-white/[0.14] text-xs text-white transition-colors"
                >เดือนถัดไป &rsaquo;</button>
            </div>
        </div>

        {{-- Calendar Body --}}
        <div class="p-5 overflow-y-auto space-y-4">
            <div x-show="unitCalendarError" x-cloak class="px-3.5 py-2 rounded-xl bg-rose-500/15 border border-rose-500/35 text-xs text-rose-300" x-text="unitCalendarError"></div>

            {{-- Legend --}}
            <div class="flex flex-wrap items-center gap-4 text-[11px] text-[#B8B8C7]">
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-emerald-500/25 border border-emerald-500/50"></span> ว่าง (เลือกจองได้)</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-rose-500/25 border border-rose-500/50"></span> ไม่ว่าง (มีคนพัก/ปิดซ่อม)</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-[#A78BFA] border border-[#C4B5FD]"></span> ช่วงวันที่คุณเลือก</span>
            </div>

            {{-- Weekday Headers (Mon - Sun) --}}
            <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-medium text-[#8E8E9E]">
                <div>จ</div><div>อ</div><div>พ</div><div>พฤ</div><div>ศ</div><div>ส</div><div>อา</div>
            </div>

            {{-- Month Days Grid --}}
            <div class="grid grid-cols-7 gap-1.5" :class="unitCalendarLoading ? 'opacity-50 pointer-events-none' : ''">
                <template x-for="blank in (unitCalendarData?.leading_blanks || 0)" :key="'b' + blank">
                    <div class="h-14 sm:h-16 rounded-xl bg-white/[0.015]"></div>
                </template>

                <template x-for="d in (unitCalendarData?.days || [])" :key="d.date">
                    <button
                        type="button"
                        :disabled="d.is_past && d.state !== 'booked'"
                        @click="onCalendarDayClick(d)"
                        :title="d.is_past ? 'วันที่ผ่านมาแล้ว' : (d.state === 'available' ? 'ว่าง — คลิกเลือก' : (d.label + (d.code ? ' (' + d.code + ')' : '')))"
                        :class="calendarDayClass(d)"
                        class="h-14 sm:h-16 rounded-xl border p-1.5 flex flex-col items-start justify-between text-left transition-all relative overflow-hidden"
                    >
                        <div class="w-full flex items-center justify-between gap-1">
                            <span class="text-xs sm:text-sm font-bold tabular-nums" x-text="d.day"></span>
                            <span x-show="d.is_today" class="text-[9px] px-1 rounded bg-white/15 text-white">วันนี้</span>
                        </div>
                        <span
                            class="text-[9px] sm:text-[10px] font-medium truncate w-full"
                            x-text="d.is_past ? (d.state === 'booked' ? 'เข้าพักแล้ว' : 'ผ่านมาแล้ว') : (d.state === 'available' ? (d.date === unitCalendarPickIn ? 'เช็กอิน' : (d.date === unitCalendarPickOut ? 'เช็กเอาต์' : 'ว่าง')) : (d.state === 'booked' ? 'ไม่ว่าง' : 'ซ่อม/บล็อก'))"
                        ></span>
                    </button>
                </template>
            </div>
        </div>

        {{-- Footer: Selected Range & Quick Apply --}}
        <div class="px-5 py-3.5 border-t border-white/[0.08] bg-[#161620] flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-[#D4D4DD]">
                <template x-if="unitCalendarPickIn">
                    <span>
                        เลือก: <strong class="text-[#DDD6FE] font-mono" x-text="unitCalendarPickIn"></strong>
                        &rarr;
                        <strong class="text-[#DDD6FE] font-mono" x-text="unitCalendarPickOut || '(กรุณาคลิกเลือกวันเช็กเอาต์)'"></strong>
                    </span>
                </template>
                <template x-if="!unitCalendarPickIn">
                    <span class="text-[#8E8E9E]">คลิกวันที่สีเขียววันแรก เพื่อกำหนดวันเช็กอิน</span>
                </template>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="unitCalendarPickIn = ''; unitCalendarPickOut = ''; unitCalendarError = '';"
                    x-show="unitCalendarPickIn"
                    class="px-3 py-1.5 rounded-xl bg-white/[0.05] hover:bg-white/[0.1] text-xs text-[#B8B8C7]"
                >ล้างที่เลือก</button>
                <button
                    type="button"
                    :disabled="!unitCalendarPickIn || !unitCalendarPickOut"
                    @click="applyUnitCalendarBooking()"
                    class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-40 text-[#0B0B0F] text-xs font-semibold transition-colors"
                >+ ใช้ช่วงวันที่นี้สร้างใบจอง</button>
            </div>
        </div>
    </div>
</div>
