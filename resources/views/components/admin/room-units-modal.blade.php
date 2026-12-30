{{-- ROOM UNITS MANAGER MODAL (001, 002, 003, 004... ขับเคลื่อนด้วย Alpine + AJAX แบบเรียลไทม์) --}}
<div
    x-show="unitsModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
    @click.self="unitsModal = false"
>
    <div class="w-full max-w-5xl max-h-[92vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
        <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between shrink-0 bg-[#16161F]">
            <div>
                <h2 class="text-base sm:text-lg font-medium text-white">จัดการเลขห้องจริง (Room Units)</h2>
                <p class="text-xs text-[#8E8E9E] mt-0.5">เพิ่มเลขห้อง 001, 002... และเอาเมาส์ชี้ปุ่มสถานะเพื่อกดสลับ "พร้อมใช้ / ปิดซ่อม" ได้ทันที</p>
            </div>
            <button type="button" @click="unitsModal = false" class="p-2 rounded-xl text-[#8E8E9E] hover:text-white hover:bg-white/[0.06] transition-colors">
                <x-icon name="close" class="w-5 h-5" stroke="1.5" />
            </button>
        </div>

        <div class="p-6 sm:p-7 overflow-y-auto space-y-5">
            <div x-show="unitsError" x-cloak class="px-4 py-2.5 rounded-xl bg-rose-500/15 border border-rose-500/35 text-xs text-rose-300" x-text="unitsError"></div>

            <form method="POST" action="{{ route('admin.room-units.store') }}" @submit.prevent="submitRoomUnitAddAjax($event)" class="p-4 sm:p-5 rounded-xl bg-[#0E0E13] border border-white/[0.08] grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="sm:col-span-5">
                    <label class="block text-[11px] text-[#C8C8D4] mb-1.5">ประเภทห้องพัก *</label>
                    <select name="room_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                        <template x-for="r in rooms" :key="'opt-' + r.id">
                            <option :value="r.id" x-text="r.name"></option>
                        </template>
                    </select>
                </div>
                <div class="sm:col-span-4">
                    <label class="block text-[11px] text-[#C8C8D4] mb-1.5">เลขห้อง (เช่น 005) *</label>
                    <input type="text" name="room_number" x-model="newUnitNumber" required placeholder="005" class="w-full px-3.5 py-2.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                </div>
                <div class="sm:col-span-3">
                    <button type="submit" :disabled="ajaxBusy" class="w-full py-2.5 px-4 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold shadow-lg shadow-[#A78BFA]/15 transition-all">
                        <span x-text="ajaxBusy ? 'กำลังบันทึก...' : '+ เพิ่มเลขห้อง'"></span>
                    </button>
                </div>
            </form>

            <div class="space-y-4">
                <template x-for="r in rooms" :key="'grp-' + r.id">
                    <div class="p-5 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <p class="text-sm font-semibold text-[#DDD6FE]" x-text="r.name"></p>
                            <span class="px-2.5 py-0.5 rounded-full bg-white/[0.05] text-[11px] text-[#9D9DAE]" x-text="(r.units?.length || 0) + ' ห้อง'"></span>
                        </div>
                        <div class="flex flex-wrap gap-2.5">
                            <template x-if="!r.units || r.units.length === 0">
                                <span class="text-xs text-[#6E6E7E]">ยังไม่มีเลขห้อง</span>
                            </template>

                            <template x-for="u in (r.units || [])" :key="'unit-' + u.id">
                                <div class="inline-flex items-center gap-2.5 pl-3.5 pr-2 py-2 rounded-xl bg-[#16161F] border border-white/[0.09] hover:border-white/20 transition-colors text-xs shadow-sm">
                                    <span class="font-semibold text-white tracking-wide" x-text="'ห้อง ' + u.room_number"></span>

                                    <form method="POST" :action="u.toggle_url" @submit.prevent="toggleRoomUnitAjax($event, r.id, u.id)">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            :disabled="ajaxBusy"
                                            :title="'คลิกเพื่อเปลี่ยนเป็น ' + (u.status === 1 ? 'ปิดซ่อม' : 'พร้อมใช้')"
                                            :class="u.status === 1
                                                ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300 hover:bg-amber-500/20 hover:border-amber-400/60 hover:text-amber-200 hover:shadow-sm'
                                                : 'bg-rose-500/15 border-rose-500/35 text-rose-300 hover:bg-emerald-500/20 hover:border-emerald-400/60 hover:text-emerald-200 hover:shadow-sm'"
                                            class="group/status cursor-pointer inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-medium transition-all duration-150"
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full" :class="u.status === 1 ? 'bg-emerald-400 group-hover/status:bg-amber-300' : 'bg-rose-400 group-hover/status:bg-emerald-300'"></span>
                                            <span class="group-hover/status:hidden" x-text="u.status === 1 ? 'พร้อมใช้' : 'ปิดซ่อม'"></span>
                                            <span class="hidden group-hover/status:inline" x-text="u.status === 1 ? 'เปลี่ยนเป็นปิดซ่อม' : 'เปลี่ยนเป็นพร้อมใช้'"></span>
                                        </button>
                                    </form>

                                    <form
                                        method="POST"
                                        :action="u.destroy_url"
                                        @submit.prevent="deleteRoomUnitAjax($event, r.id, u.id, u.room_number)"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            :disabled="ajaxBusy"
                                            :title="'เอาเลขห้อง ' + u.room_number + ' ออก'"
                                            class="w-6 h-6 rounded-lg bg-white/[0.04] border border-white/[0.07] text-[#8E8E9E] hover:bg-rose-500/20 hover:border-rose-500/45 hover:text-rose-300 inline-flex items-center justify-center transition-all"
                                        >
                                            <x-icon name="close" class="w-3.5 h-3.5" stroke="1.8" />
                                        </button>
                                    </form>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
