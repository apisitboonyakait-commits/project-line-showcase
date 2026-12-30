{{-- Modal จัดการใบจอง + เพิ่มสลิป/การเงินด้านบน + รูปสลิปขนาดเล็กคลิกขยาย + AJAX เต็มรูปแบบ --}}
<div
    x-show="detailModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-5 bg-black/80 backdrop-blur-sm"
    @click.self="detailModal = false"
>
    <div class="w-full max-w-6xl max-h-[94vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
        {{-- Header --}}
        <div class="px-6 py-4 border-b border-white/[0.07] flex flex-wrap items-center justify-between gap-3 shrink-0 bg-[#16161F]">
            <div x-show="detail">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-base sm:text-lg font-semibold text-white" x-text="detail ? (detail.booking.room_name + ' — ห้อง ' + detail.booking.room_number) : ''"></h2>
                    <span class="px-2 py-0.5 rounded-md bg-[#A78BFA]/20 text-[#DDD6FE] text-xs font-mono" x-text="detail?.booking.booking_code"></span>
                    <span x-show="detail?.booking.needs_refund" class="px-2 py-0.5 rounded-md bg-rose-500/20 border border-rose-500/40 text-rose-300 text-xs font-semibold">รอคืนเงิน</span>
                </div>
                <p class="text-xs text-[#9D9DAE] mt-0.5" x-text="detail ? (detail.booking.customer_name + ' · ' + (detail.booking.customer_phone || '-') + ' · เข้าพัก ' + detail.booking.check_in_date + ' ถึง ' + detail.booking.check_out_date + ' (' + detail.booking.nights + ' คืน)') : ''"></p>
            </div>
            <div x-show="!detail" class="text-sm text-[#9D9DAE]">กำลังโหลดข้อมูลใบจอง...</div>

            <button type="button" @click="detailModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                <x-icon name="close" class="w-5 h-5" stroke="1.5" />
            </button>
        </div>

        <div x-show="detailLoading" class="p-12 text-center text-sm text-[#8E8E9E]">กำลังดึงข้อมูลใบจองและสลิป...</div>

        <div x-show="detail && !detailLoading" class="flex-1 overflow-y-auto p-5 sm:p-6 space-y-5">
            {{-- Financial Ledger Summary Strip --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
                <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-white/[0.07]">
                    <p class="text-[11px] text-[#8E8E9E]">ยอดรวมใบจอง</p>
                    <p class="text-lg font-semibold text-white tabular-nums mt-0.5" x-text="formatBaht(detail?.booking.total_amount)"></p>
                    <p class="text-[10px] text-[#6E6E7E]" x-text="detail ? ('ห้อง ฿' + Number(detail.booking.subtotal).toLocaleString() + (detail.booking.extras_amount > 0 ? ' + เสริม/อื่นๆ ฿' + Number(detail.booking.extras_amount).toLocaleString() : '') + (detail.booking.discount_amount > 0 ? ' − ลด ฿' + Number(detail.booking.discount_amount).toLocaleString() : '')) : ''"></p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-emerald-500/20">
                    <p class="text-[11px] text-emerald-300/80">อนุมัติแล้ว (รายได้จริง)</p>
                    <p class="text-lg font-semibold text-emerald-300 tabular-nums mt-0.5" x-text="formatBaht(detail?.booking.paid_amount)"></p>
                    <p class="text-[10px] text-[#8E8E9E]" x-text="detail?.booking.payment_status_label"></p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-amber-500/20">
                    <p class="text-[11px] text-amber-300/80">สลิปรอแอดมินตรวจ</p>
                    <p class="text-lg font-semibold text-amber-300 tabular-nums mt-0.5" x-text="formatBaht(detail?.booking.pending_amount)"></p>
                    <p class="text-[10px] text-[#8E8E9E]" x-text="detail && detail.booking.pending_amount > 0 ? ((detail.booking.paid_amount + detail.booking.pending_amount >= detail.booking.total_amount) ? 'ยอดสะสมครบพร้อมอนุมัติ' : 'ยอดสะสมยังไม่ครบ') : 'ไม่มีรายการค้างตรวจ'"></p>
                </div>
                <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-white/[0.07]">
                    <p class="text-[11px] text-[#8E8E9E]">คงเหลือต้องชำระ</p>
                    <p class="text-lg font-semibold text-white tabular-nums mt-0.5" x-text="formatBaht(detail?.booking.remaining_amount)"></p>
                    <p class="text-[10px] text-[#8E8E9E]" x-text="'สถานะจอง: ' + (detail?.booking.booking_status_label || '')"></p>
                </div>
            </div>

            {{-- Horizontal Status Stepper Track (Below KPI Cards) --}}
            <div class="px-4 py-3.5 rounded-xl bg-[#0E0E13] border border-white/[0.07]">
                <template x-if="detail && detail.booking.booking_status !== 4">
                    <div class="grid grid-cols-4 gap-2 items-start">
                        @php
                            $stepperSteps = [
                                ['step' => 0, 'title' => 'รอยืนยัน', 'sub' => 'สร้างใบจอง'],
                                ['step' => 1, 'title' => 'ยืนยันแล้ว', 'sub' => 'ล็อกห้องเรียบร้อย'],
                                ['step' => 2, 'title' => 'เช็กอินแล้ว', 'sub' => 'กำลังเข้าพัก'],
                                ['step' => 3, 'title' => 'เช็กเอาต์แล้ว', 'sub' => 'คืนกุญแจเสร็จสิ้น'],
                            ];
                        @endphp
                        @foreach ($stepperSteps as $idx => $s)
                            @php $stepVal = $s['step']; @endphp
                            <div class="relative flex flex-col items-center text-center">
                                @if ($idx < 3)
                                    <div
                                        :class="(detail?.booking.booking_status || 0) > {{ $stepVal }} ? 'bg-emerald-500/60' : 'bg-white/[0.1]'"
                                        class="hidden sm:block absolute top-3.5 left-[55%] right-[-45%] h-[2px] rounded-full transition-colors"
                                    ></div>
                                @endif
                                <div
                                    :class="{
                                        'bg-emerald-500/20 border-emerald-400 text-emerald-300': (detail?.booking.booking_status || 0) > {{ $stepVal }},
                                        'bg-indigo-500/25 border-indigo-400 text-indigo-200 ring-2 ring-indigo-500/25': (detail?.booking.booking_status || 0) === {{ $stepVal }},
                                        'bg-[#13131A] border-white/[0.14] text-[#6E6E7E]': (detail?.booking.booking_status || 0) < {{ $stepVal }},
                                    }"
                                    class="relative z-10 w-7 h-7 rounded-full border flex items-center justify-center text-[11px] font-bold transition-colors"
                                >
                                    <span x-show="(detail?.booking.booking_status || 0) > {{ $stepVal }}">✓</span>
                                    <span x-show="(detail?.booking.booking_status || 0) <= {{ $stepVal }}">{{ $idx + 1 }}</span>
                                </div>
                                <p
                                    :class="(detail?.booking.booking_status || 0) >= {{ $stepVal }} ? 'text-white font-semibold' : 'text-[#7D7D8E]'"
                                    class="text-[11px] mt-1.5 leading-tight"
                                >{{ $s['title'] }}</p>
                                <p class="text-[10px] text-[#6E6E7E] hidden sm:block mt-0.5">{{ $s['sub'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </template>

                <template x-if="detail && detail.booking.booking_status === 4">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-rose-500/20 border border-rose-400/50 text-rose-300 font-bold inline-flex items-center justify-center text-xs">✕</span>
                            <div>
                                <span class="font-semibold text-rose-300">สถานะปัจจุบัน: ยกเลิกใบจองแล้ว</span>
                                <span x-show="detail.booking.cancel_reason" class="text-[#9D9DAE] ml-1.5" x-text="'(' + detail.booking.cancel_reason + ')'"></span>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-500/15 border border-rose-500/30 text-[11px] font-medium text-rose-200" x-text="detail.booking.needs_refund ? 'รอคืนเงินลูกค้า' : 'ปิดใบจองแล้ว'"></span>
                    </div>
                </template>
            </div>

            {{-- Detail Tabs (Invoice first, soft tab colors, red circular badge on pending actions) --}}
            <div class="flex flex-wrap gap-1.5 p-1.5 rounded-xl bg-[#0E0E13] border border-white/[0.08] w-fit">
                <button
                    type="button"
                    @click="detailTab = 'invoice'"
                    :class="detailTab === 'invoice' ? 'bg-indigo-500/20 border-indigo-400/40 text-indigo-200 shadow-sm' : 'border-transparent text-indigo-200/70 hover:text-indigo-100 hover:bg-indigo-500/10'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs font-medium transition-colors"
                >
                    <span>ใบแจ้งยอด / Invoice</span>
                    <span
                        x-show="invoicePendingBadge() > 0"
                        x-text="invoicePendingBadge()"
                        class="min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold inline-flex items-center justify-center tabular-nums leading-none"
                    ></span>
                </button>

                <button
                    type="button"
                    @click="detailTab = 'payments'"
                    :class="detailTab === 'payments' ? 'bg-emerald-500/20 border-emerald-400/40 text-emerald-200 shadow-sm' : 'border-transparent text-emerald-200/70 hover:text-emerald-100 hover:bg-emerald-500/10'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs font-medium transition-colors"
                >
                    <span>สลิป &amp; การเงิน (<span x-text="detail?.payments.length || 0"></span>)</span>
                    <span
                        x-show="paymentsPendingBadge() > 0"
                        x-text="paymentsPendingBadge()"
                        class="min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold inline-flex items-center justify-center tabular-nums leading-none"
                    ></span>
                </button>

                <button
                    type="button"
                    @click="detailTab = 'charges'"
                    :class="detailTab === 'charges' ? 'bg-amber-500/20 border-amber-400/40 text-amber-200 shadow-sm' : 'border-transparent text-amber-200/70 hover:text-amber-100 hover:bg-amber-500/10'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs font-medium transition-colors"
                >
                    <span>บริการเสริม &amp; Damage (<span x-text="detail?.charges?.length || 0"></span>)</span>
                    <span
                        x-show="chargesPendingBadge() > 0"
                        x-text="chargesPendingBadge()"
                        class="min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold inline-flex items-center justify-center tabular-nums leading-none"
                    ></span>
                </button>

                <button
                    type="button"
                    @click="detailTab = 'manage'"
                    :class="detailTab === 'manage' ? 'bg-sky-500/20 border-sky-400/40 text-sky-200 shadow-sm' : 'border-transparent text-sky-200/70 hover:text-sky-100 hover:bg-sky-500/10'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg border text-xs font-medium transition-colors"
                >
                    <span>เปลี่ยนสถานะ &amp; ย้ายเลขห้อง</span>
                    <span
                        x-show="managePendingBadge() > 0"
                        x-text="managePendingBadge()"
                        class="min-w-[16px] h-4 px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold inline-flex items-center justify-center tabular-nums leading-none"
                    ></span>
                </button>
            </div>

            {{-- Locked Notice (Cancelled or Checked Out) --}}
            <div x-show="isDetailLocked()" x-cloak class="p-3.5 rounded-xl bg-rose-500/10 border border-rose-500/30 flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <p class="text-xs font-semibold text-rose-300" x-text="'ใบจองสถานะ \"' + (detail?.booking.booking_status_label || '') + '\" — ระบบล็อกการแนบสลิป รับเงิน และอนุมัติ/ปฏิเสธชั่วคราว'"></p>
                    <p class="text-[11px] text-rose-200/80">หากต้องการเปิดใช้งานใบจองนี้อีกครั้ง (เช่น สื่อสารผิดพลาด) กรุณาเปลี่ยนสถานะใบจองกลับก่อนจึงจะทำรายการต่อได้</p>
                </div>
                <button type="button" @click="detailTab = 'manage'" class="px-3 py-1.5 rounded-lg bg-rose-500/20 hover:bg-rose-500/30 border border-rose-500/40 text-xs font-semibold text-rose-200 shrink-0 transition-colors">
                    ไปเปลี่ยนสถานะกลับ →
                </button>
            </div>

            {{-- TAB 1: SLIPS & PAYMENTS --}}
            <div x-show="detailTab === 'payments'" class="space-y-5">
                {{-- TOP: 2-Column Add Payment / Slip Upload --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                    {{-- Left Card: Upload Slip --}}
                    <form
                        method="POST"
                        :action="detail?.booking.slip_upload_url"
                        enctype="multipart/form-data"
                        @submit.prevent="submitAjaxForm($event)"
                        :class="isDetailLocked() ? 'opacity-50 pointer-events-none select-none' : ''"
                        class="lg:col-span-6 p-4 rounded-2xl bg-[#0E0E13] border border-white/[0.08] space-y-3 transition-opacity"
                    >
                        @csrf
                        <fieldset :disabled="isDetailLocked()" class="contents">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-5 h-5 rounded-full bg-[#A78BFA]/20 text-[#DDD6FE] text-xs font-bold inline-flex items-center justify-center">+</span>
                                <h3 class="text-xs font-semibold text-white">แนบสลิปโอนเงิน</h3>
                            </div>
                            <span x-show="isDetailLocked()" class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300 text-[10px] font-medium" x-text="'ล็อก (' + (detail?.booking.booking_status_label || '') + ')'"></span>
                            <span x-show="!isDetailLocked()" class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 text-[10px] font-medium">ตรวจ QR &amp; ยอดอัตโนมัติ</span>
                        </div>

                        <label class="group relative flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#A78BFA]/35 hover:border-[#A78BFA] bg-[#13131A] p-3.5 cursor-pointer transition-colors min-h-[104px]">
                            <input
                                type="file"
                                name="slip"
                                required
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                @change="validateSlipInput($event)"
                                class="sr-only"
                            >
                            <template x-if="!slipPreviewUrl">
                                <div class="text-center space-y-1">
                                    <p class="text-xs font-medium text-white">คลิกเพื่อเลือกรูปสลิปโอนเงิน</p>
                                    <p class="text-[10px] text-[#7D7D8E]">JPG, PNG, WEBP ไม่เกิน 5MB (รองรับโอนแบ่งจ่ายหลายสลิป)</p>
                                </div>
                            </template>
                            <template x-if="slipPreviewUrl">
                                <div class="flex items-center gap-3">
                                    <img :src="slipPreviewUrl" alt="Preview" class="h-16 w-12 rounded-lg object-cover border border-white/15">
                                    <div class="text-left">
                                        <p class="text-xs font-medium text-[#DDD6FE]">เลือกรูปเรียบร้อย</p>
                                        <p class="text-[10px] text-[#7D7D8E]">คลิกเพื่อเปลี่ยนรูป</p>
                                    </div>
                                </div>
                            </template>
                        </label>
                        <p x-show="slipUploadError" x-cloak x-text="slipUploadError" class="text-xs text-rose-400"></p>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-4">
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">ยอดเงิน (เว้นว่างให้ระบบอ่าน)</label>
                                <input type="number" step="0.01" min="0" name="amount" placeholder="อัตโนมัติ" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">หมายเหตุสลิป</label>
                                <input type="text" name="note" placeholder="โอนรอบ 1 / เพิ่ม" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div class="sm:col-span-4">
                                <button
                                    type="submit"
                                    :disabled="ajaxBusy || isDetailLocked()"
                                    class="w-full py-2 px-3 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold transition-colors inline-flex items-center justify-center gap-1.5"
                                >
                                    <span x-text="ajaxBusy ? 'กำลังตรวจ...' : 'อัปโหลดสลิป'"></span>
                                </button>
                            </div>
                        </div>
                        </fieldset>
                    </form>

                    {{-- Right Card: Manual Entry (Cash / Card / Refund + Optional Receipt Image) --}}
                    <form
                        method="POST"
                        enctype="multipart/form-data"
                        :action="detail?.booking.manual_payment_url"
                        @submit.prevent="submitAjaxForm($event)"
                        :class="(isDetailLocked() && !(detail?.booking.paid_amount > 0)) ? 'opacity-50 pointer-events-none select-none' : ''"
                        class="lg:col-span-6 p-4 rounded-2xl bg-[#0E0E13] border border-white/[0.08] flex flex-col justify-between space-y-3 transition-opacity"
                    >
                        @csrf
                        <fieldset :disabled="isDetailLocked() && !(detail?.booking.paid_amount > 0)" class="contents">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="text-xs font-semibold text-white">บันทึกด้วยตนเอง (Manual Entry)</h3>
                            <span x-show="isDetailLocked() && detail?.booking.paid_amount > 0" class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300 text-[10px] font-medium">เฉพาะบันทึกคืนเงิน</span>
                            <span x-show="isDetailLocked() && !(detail?.booking.paid_amount > 0)" class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300 text-[10px] font-medium" x-text="'ล็อก (' + (detail?.booking.booking_status_label || '') + ')'"></span>
                            <span x-show="!isDetailLocked()" class="text-[10px] text-[#7D7D8E]">เงินสด / บัตร / คืนเงิน</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">ประเภทการชำระ *</label>
                                <select name="payment_type" x-model="manualPaymentType" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                    <option value="full" :disabled="isDetailLocked()">ชำระเต็มจำนวน / FULL</option>
                                    <option value="deposit" :disabled="isDetailLocked()">เงินมัดจำ / DEPOSIT</option>
                                    <option value="balance" :disabled="isDetailLocked()">ชำระส่วนที่เหลือ / BALANCE</option>
                                    <option value="refund">คืนเงินลูกค้า / REFUND</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">ช่องทางรับเงิน *</label>
                                <select name="method" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                    <option value="transfer">โอนเงินธนาคาร</option>
                                    <option value="cash">เงินสด</option>
                                    <option value="card">บัตรเครดิต/เดบิต</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-4">
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">จำนวนเงิน (฿) *</label>
                                <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">ชื่อผู้โอน / หมายเหตุ</label>
                                <input type="text" name="note" placeholder="ชื่อผู้โอน หรือหมายเหตุ" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div class="sm:col-span-4">
                                <button
                                    type="submit"
                                    :disabled="ajaxBusy || (isDetailLocked() && !(detail?.booking.paid_amount > 0))"
                                    class="w-full py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold transition-colors"
                                >
                                    <span x-text="ajaxBusy ? 'กำลังบันทึก...' : '+ บันทึกรายการ'"></span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] text-[#8E8E9E] mb-1">แนบรูปหลักฐาน/ใบเสร็จ (ไม่บังคับ)</label>
                            <input type="file" name="receipt" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-[#9D9DAE] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-white/[0.08] file:text-white hover:file:bg-white/[0.14]">
                        </div>
                        </fieldset>
                    </form>
                </div>

                {{-- BOTTOM: Compact Payment & Slip History with Small Clickable Thumbnail --}}
                <div class="space-y-3">
                    <h3 class="text-xs font-semibold text-[#D4D4DD]">
                        ประวัติรายการ (<span x-text="detail?.payments.length || 0"></span>)
                    </h3>

                    <template x-if="detail && detail.payments.length === 0">
                        <div class="p-6 rounded-xl bg-[#0E0E13] border border-white/[0.06] text-center text-xs text-[#7D7D8E]">
                            ยังไม่มีรายการสลิปหรือการชำระเงินสำหรับใบจองนี้
                        </div>
                    </template>

                    <template x-for="pay in (detail?.payments || [])" :key="pay.id">
                        <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-white/[0.08] space-y-2.5">
                            <div class="flex items-start gap-3">
                                {{-- Small Clickable Thumbnail (Click to enlarge) --}}
                                <template x-if="pay.has_slip">
                                    <button
                                        type="button"
                                        @click="slipLightboxUrl = pay.slip_url"
                                        title="คลิกเพื่อขยายดูสลิปขนาดเต็ม"
                                        class="group relative w-12 h-16 rounded-lg overflow-hidden border border-white/15 hover:border-[#A78BFA] bg-[#16161F] shrink-0 transition-all"
                                    >
                                        <img :src="pay.slip_url" alt="Slip" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform">
                                        <span class="absolute inset-0 bg-black/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center text-[10px] text-white font-semibold">ขยาย</span>
                                    </button>
                                </template>
                                <template x-if="!pay.has_slip">
                                    <div class="w-12 h-12 rounded-lg border border-white/[0.08] bg-[#15151F] flex items-center justify-center shrink-0 text-xs font-bold" :class="pay.payment_type === 'refund' ? 'text-rose-300' : 'text-emerald-300'" x-text="pay.payment_type === 'refund' ? '↩' : '฿'"></div>
                                </template>

                                {{-- Row Info --}}
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span
                                                class="px-2 py-0.5 rounded-md text-[11px] font-semibold border"
                                                :class="{
                                                    'bg-emerald-500/15 text-emerald-300 border-emerald-500/30': pay.status === 2,
                                                    'bg-amber-500/15 text-amber-300 border-amber-500/30': pay.status === 1,
                                                    'bg-rose-500/15 text-rose-300 border-rose-500/30': pay.status === 0 || pay.status === 3
                                                }"
                                                x-text="pay.status_label"
                                            ></span>
                                            <span class="px-2 py-0.5 rounded-md bg-white/[0.06] text-[10px] uppercase text-[#C8C8D4]" x-text="pay.payment_type"></span>
                                            <span class="px-2 py-0.5 rounded-md bg-white/[0.04] text-[10px] uppercase text-[#9D9DAE]" x-text="pay.method"></span>
                                            <template x-if="pay.verify_status && pay.verify_status !== 'manual'">
                                                <span
                                                    class="px-2 py-0.5 rounded-md text-[10px] font-medium"
                                                    :class="{
                                                        'bg-emerald-500/15 text-emerald-300': pay.verify_status === 'verified',
                                                        'bg-amber-500/15 text-amber-300': pay.verify_status === 'suspect' || pay.verify_status === 'unavailable',
                                                        'bg-rose-500/15 text-rose-300': pay.verify_status === 'rejected'
                                                    }"
                                                    x-text="pay.verify_status === 'verified' ? ('ตรวจสลิปอัตโนมัติผ่าน' + (pay.verify_confidence ? ' (' + pay.verify_confidence + '%)' : '')) : (pay.verify_status === 'suspect' ? 'น่าสงสัย / ตรวจเพิ่ม' : (pay.verify_status === 'rejected' ? 'ไม่ผ่านคัดกรอง' : 'รอตรวจมือ'))"
                                                ></span>
                                            </template>
                                        </div>

                                        <span class="text-base font-semibold tabular-nums" :class="pay.payment_type === 'refund' ? 'text-rose-300' : 'text-white'" x-text="(pay.payment_type === 'refund' ? '-' : '') + formatBaht(pay.amount)"></span>
                                    </div>

                                    <template x-if="pay.verify_note">
                                        <p class="px-2.5 py-1.5 rounded-lg bg-[#16161F] border border-white/[0.06] text-[11px] text-[#C8C8D4]" x-text="pay.verify_note"></p>
                                    </template>

                                    <template x-if="pay.reject_reason && pay.reject_reason !== pay.verify_note">
                                        <p class="px-2.5 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/25 text-[11px] text-rose-300" x-text="'เหตุผลที่ไม่ผ่าน: ' + pay.reject_reason"></p>
                                    </template>

                                    {{-- Pending Review -> Editable Fields + Approve / Reject (AJAX, locked when cancelled or checked out) --}}
                                    <template x-if="pay.status === 1 && !isDetailLocked()">
                                        <div class="space-y-2.5 pt-1">
                                            <form method="POST" :action="pay.approve_url" @submit.prevent="approveSlipAjax($event)" class="space-y-2">
                                                @csrf
                                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2">
                                                    <div>
                                                        <label class="block text-[10px] text-[#8E8E9E] mb-1">ยอดเงินจริงบนสลิป (บาท) *</label>
                                                        <input type="number" step="0.01" min="0.01" name="amount" :value="pay.amount" required class="w-full px-2.5 py-1.5 rounded-lg bg-[#13131A] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] text-[#8E8E9E] mb-1">เลขที่อ้างอิง (Ref)</label>
                                                        <input type="text" name="trans_ref" :value="pay.trans_ref" class="w-full px-2.5 py-1.5 rounded-lg bg-[#13131A] border border-white/[0.1] text-xs font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] text-[#8E8E9E] mb-1">ชื่อผู้โอน</label>
                                                        <input type="text" name="sender_name" :value="pay.sender_name" class="w-full px-2.5 py-1.5 rounded-lg bg-[#13131A] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                                    </div>
                                                    <div>
                                                        <label class="block text-[10px] text-[#8E8E9E] mb-1">ธนาคารผู้โอน</label>
                                                        <input type="text" name="sender_bank" :value="pay.sender_bank" class="w-full px-2.5 py-1.5 rounded-lg bg-[#13131A] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap items-center justify-end gap-2">
                                                    <button type="submit" :disabled="ajaxBusy" class="px-3.5 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold transition-colors">
                                                        อนุมัติยอดนี้
                                                    </button>
                                                </div>
                                            </form>

                                            <form method="POST" :action="pay.reject_url" @submit.prevent="rejectSlipAjax($event)" novalidate class="flex flex-col sm:flex-row gap-2 pt-2 border-t border-white/[0.06]">
                                                @csrf
                                                <input type="text" name="reject_reason" placeholder="ระบุเหตุผลหากปฏิเสธ (หรือกดปฏิเสธเพื่อพิมพ์ในป๊อปอัป)" class="flex-1 px-3 py-1.5 rounded-lg bg-[#13131A] border border-rose-500/25 text-xs text-white placeholder-[#6E6E7E] focus:border-rose-400 focus:ring-0">
                                                <button type="submit" :disabled="ajaxBusy" class="px-3.5 py-1.5 rounded-lg bg-rose-500/15 border border-rose-500/35 text-xs font-medium text-rose-300 hover:bg-rose-500/25 shrink-0">
                                                    ปฏิเสธสลิป
                                                </button>
                                            </form>
                                        </div>
                                    </template>

                                    <template x-if="pay.status === 1 && isDetailLocked()">
                                        <div class="px-3 py-2 rounded-lg bg-rose-500/10 border border-rose-500/25 text-[11px] text-rose-300 flex flex-wrap items-center justify-between gap-2">
                                            <span x-text="'ล็อกการอนุมัติ/ปฏิเสธ — ใบจองสถานะ \"' + (detail?.booking.booking_status_label || '') + '\" (ต้องเปลี่ยนสถานะใบจองกลับก่อน)'"></span>
                                            <button type="button" @click="detailTab = 'manage'" class="underline font-medium hover:text-white">เปลี่ยนสถานะกลับ</button>
                                        </div>
                                    </template>

                                    {{-- Approved / Rejected Compact Read-Only Row --}}
                                    <template x-if="pay.status !== 1">
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-[11px] text-[#9D9DAE] pt-1 border-t border-white/[0.05]">
                                            <div class="truncate"><span class="text-[#6E6E7E]">ผู้โอน:</span> <span class="text-[#E4E4EC]" x-text="pay.sender_name || '-'"></span></div>
                                            <div class="truncate"><span class="text-[#6E6E7E]">ธนาคาร:</span> <span class="text-[#E4E4EC]" x-text="pay.sender_bank || '-'"></span></div>
                                            <div class="truncate"><span class="text-[#6E6E7E]">Ref:</span> <span class="font-mono text-[#C4B5FD]" x-text="pay.trans_ref || '-'"></span></div>
                                            <div class="truncate"><span class="text-[#6E6E7E]">ตรวจโดย:</span> <span class="text-[#E4E4EC]" x-text="(pay.verified_by || '-') + (pay.verified_at ? ' · ' + pay.verified_at : '')"></span></div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- TAB 2: ITEMIZED STRUCTURED INVOICE --}}
            <div x-show="detailTab === 'invoice'" x-cloak class="space-y-4">
                <div class="p-5 sm:p-7 rounded-2xl bg-[#0E0E13] border border-white/[0.09] space-y-6">
                    {{-- 1. Top Header Row --}}
                    <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-white/[0.1]">
                        <div class="space-y-2">
                            <div class="inline-flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-lg bg-indigo-500/25 border border-indigo-400/40 text-indigo-200 font-display text-lg font-semibold inline-flex items-center justify-center">A</span>
                                <span class="text-xs font-semibold tracking-wider uppercase text-[#C8C8D4]">Aurelia Cove Resort</span>
                            </div>
                            <h3 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">Invoice</h3>
                        </div>

                        <div class="flex flex-col items-end gap-2.5">
                            <button
                                type="button"
                                @click="printBookingInvoice()"
                                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-indigo-500/20 hover:bg-indigo-500/30 border border-indigo-400/35 text-xs font-semibold text-indigo-200 transition-colors"
                            >
                                พิมพ์ใบเสร็จ / Save PDF
                            </button>
                            <div class="grid grid-cols-2 gap-x-6 gap-y-1 text-xs text-right">
                                <span class="text-[#7D7D8E]">เลขที่ใบแจ้งยอด</span>
                                <span class="font-mono font-semibold text-white" x-text="detail?.booking.booking_code"></span>
                                <span class="text-[#7D7D8E]">วันที่ออกบิล</span>
                                <span class="text-[#D4D4DD]" x-text="detail?.booking.created_at || '-'"></span>
                                <span class="text-[#7D7D8E]">ช่องทางการจอง</span>
                                <span class="text-[#D4D4DD]" x-text="sourceLabel(detail?.booking.source)"></span>
                            </div>
                        </div>
                    </div>

                    {{-- 2. 3-Column Parties & Stay Metadata --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pb-5 border-b border-white/[0.1] text-xs">
                        <div class="space-y-1">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-300">ผู้ให้บริการ (FROM)</p>
                            <p class="font-semibold text-white">Aurelia Cove Resort</p>
                            <p class="text-[#8E8E9E] leading-relaxed"><span x-text="contactAddress"></span><br>โทร. <span x-text="contactPhone"></span></p>
                        </div>

                        <div class="space-y-1">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-300">ออกบิลถึง (BILL TO)</p>
                            <p class="font-semibold text-white" x-text="detail?.booking.customer_name || '-'"></p>
                            <p class="text-[#8E8E9E]" x-text="'โทร. ' + (detail?.booking.customer_phone || '-')"></p>
                            <p x-show="detail?.booking.line_user_name" class="text-[11px] text-emerald-300/90" x-text="'LINE: ' + (detail?.booking.line_user_name || '')"></p>
                        </div>

                        <div class="space-y-1 sm:text-right">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-300">ข้อมูลการเข้าพัก (STAY)</p>
                            <p class="font-semibold text-white" x-text="detail ? ('ห้อง ' + detail.booking.room_number + ' · ' + detail.booking.room_name) : '-'"></p>
                            <p class="text-[#8E8E9E]" x-text="detail ? (detail.booking.check_in_date + ' ถึง ' + detail.booking.check_out_date) : ''"></p>
                            <p class="text-[#C8C8D4]" x-text="detail ? (detail.booking.nights + ' คืน · ผู้เข้าพัก ' + detail.booking.guests_count + ' ท่าน') : ''"></p>
                        </div>
                    </div>

                    {{-- 3. 5-Column Itemized Table --}}
                    <div class="overflow-x-auto rounded-xl border border-white/[0.08]">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-indigo-500/10 border-b border-white/[0.08] text-[10px] font-semibold uppercase tracking-wider text-indigo-200">
                                    <th class="py-2.5 px-3.5">รายการ (Description)</th>
                                    <th class="py-2.5 px-3">หมวดหมู่</th>
                                    <th class="py-2.5 px-3 text-center">จำนวน / คืน</th>
                                    <th class="py-2.5 px-3 text-right">ราคา/หน่วย</th>
                                    <th class="py-2.5 px-3.5 text-right">จำนวนเงิน</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/[0.07]">
                                {{-- Row 1: Room Charge --}}
                                <tr>
                                    <td class="py-3 px-3.5">
                                        <p class="font-semibold text-white" x-text="detail ? ('ค่าห้องพัก: ' + detail.booking.room_name) : ''"></p>
                                        <p class="text-[11px] text-[#7D7D8E] mt-0.5" x-text="detail ? ('ห้อง ' + detail.booking.room_number + ' · ' + detail.booking.check_in_date + ' – ' + detail.booking.check_out_date) : ''"></p>
                                    </td>
                                    <td class="py-3 px-3">
                                        <span class="px-2 py-0.5 rounded bg-indigo-500/15 text-indigo-200 text-[10px] font-medium">ห้องพัก</span>
                                    </td>
                                    <td class="py-3 px-3 text-center text-[#D4D4DD] tabular-nums" x-text="detail ? (detail.booking.nights + ' คืน') : ''"></td>
                                    <td class="py-3 px-3 text-right text-[#D4D4DD] tabular-nums" x-text="formatBaht(detail?.booking.price_per_night_snapshot)"></td>
                                    <td class="py-3 px-3.5 text-right font-semibold text-white tabular-nums" x-text="formatBaht(detail?.booking.subtotal)"></td>
                                </tr>

                                {{-- Rows 2+: Add-ons / Damages / Other Charges --}}
                                <template x-for="ch in (detail?.charges || [])" :key="ch.id">
                                    <tr :class="ch.category === 'damage' ? 'bg-rose-500/[0.04]' : ''">
                                        <td class="py-3 px-3.5">
                                            <div class="flex items-center gap-2">
                                                <p class="font-semibold text-white" x-text="ch.title"></p>
                                                <button
                                                    x-show="ch.has_evidence"
                                                    type="button"
                                                    @click="slipLightboxUrl = ch.evidence_url"
                                                    class="px-2 py-0.5 rounded bg-white/[0.08] hover:bg-white/[0.16] text-[10px] text-[#DDD6FE]"
                                                >ดูรูปหลักฐาน</button>
                                            </div>
                                            <p x-show="ch.note" class="text-[11px] text-[#8E8E9E] mt-0.5" x-text="ch.note"></p>
                                        </td>
                                        <td class="py-3 px-3">
                                            <span
                                                class="px-2 py-0.5 rounded text-[10px] font-semibold"
                                                :class="ch.category === 'damage' ? 'bg-rose-500/20 text-rose-300' : (ch.category === 'addon' ? 'bg-sky-500/15 text-sky-300' : 'bg-white/[0.07] text-[#C8C8D4]')"
                                                x-text="ch.category_label"
                                            ></span>
                                        </td>
                                        <td class="py-3 px-3 text-center text-[#D4D4DD] tabular-nums" x-text="ch.nights_multiplier > 1 ? (ch.quantity + ' × ' + ch.nights_multiplier + ' คืน') : ch.quantity"></td>
                                        <td class="py-3 px-3 text-right text-[#D4D4DD] tabular-nums" x-text="formatBaht(ch.unit_price)"></td>
                                        <td class="py-3 px-3.5 text-right font-semibold tabular-nums" :class="ch.category === 'damage' ? 'text-rose-300' : 'text-emerald-300'" x-text="'+' + formatBaht(ch.total_price)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- 4. Bottom 2-Column Payment Notes & Totals Box --}}
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 pt-2 items-start">
                        <div class="lg:col-span-6 space-y-2.5 text-xs">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-300">การชำระเงิน &amp; หมายเหตุ</p>
                            <div class="p-3.5 rounded-xl bg-[#13131A] border border-white/[0.07] space-y-1.5">
                                <p class="text-[#C8C8D4]">
                                    <span class="text-[#7D7D8E]">สถานะชำระเงิน:</span>
                                    <span class="font-semibold text-white ml-1" x-text="detail?.booking.payment_status_label"></span>
                                </p>
                                <p class="text-[#C8C8D4]" x-show="detail?.booking.note">
                                    <span class="text-[#7D7D8E]">หมายเหตุลูกค้า:</span>
                                    <span class="ml-1" x-text="detail?.booking.note"></span>
                                </p>
                                <div class="flex flex-wrap gap-2 pt-1.5">
                                    <button type="button" @click="detailTab = 'payments'" class="text-[11px] text-emerald-300 hover:underline">ไปหน้าตรวจสลิป/รับเงิน →</button>
                                    <span class="text-[#5E5E6E]">·</span>
                                    <button type="button" @click="detailTab = 'charges'" class="text-[11px] text-amber-300 hover:underline">เพิ่มบริการเสริม / Damage →</button>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-6 space-y-2 text-xs">
                            <div class="flex items-center justify-between text-[#C8C8D4]">
                                <span>ค่าห้องพัก (Subtotal)</span>
                                <span class="tabular-nums font-medium text-white" x-text="formatBaht(detail?.booking.subtotal)"></span>
                            </div>
                            <div x-show="invoiceAddonsSubtotal() > 0" class="flex items-center justify-between text-[#C8C8D4]">
                                <span>บริการเสริม (Add-ons)</span>
                                <span class="tabular-nums font-medium text-sky-300" x-text="'+' + formatBaht(invoiceAddonsSubtotal())"></span>
                            </div>
                            <div x-show="invoiceDamagesSubtotal() > 0" class="flex items-center justify-between text-rose-300">
                                <span>ค่าเสียหาย / อื่นๆ (Damage &amp; Other)</span>
                                <span class="tabular-nums font-medium" x-text="'+' + formatBaht(invoiceDamagesSubtotal())"></span>
                            </div>
                            <div x-show="detail?.booking.discount_amount > 0" class="flex items-center justify-between text-amber-300">
                                <span>ส่วนลดพิเศษ</span>
                                <span class="tabular-nums font-medium" x-text="'-' + formatBaht(detail?.booking.discount_amount)"></span>
                            </div>

                            <div class="pt-2 border-t border-white/[0.1] flex items-center justify-between font-semibold text-white">
                                <span>ยอดรวมใบแจ้งยอด (Net Total)</span>
                                <span class="tabular-nums text-sm" x-text="formatBaht(detail?.booking.total_amount)"></span>
                            </div>
                            <div class="flex items-center justify-between text-emerald-300">
                                <span>ชำระแล้ว (อนุมัติแล้ว)</span>
                                <span class="tabular-nums font-medium" x-text="'-' + formatBaht(detail?.booking.paid_amount)"></span>
                            </div>

                            {{-- Highlighted Total Due Banner --}}
                            <div
                                :class="(detail?.booking.remaining_amount || 0) > 0
                                    ? 'bg-indigo-500/20 border-indigo-400/45 text-white'
                                    : 'bg-emerald-500/20 border-emerald-400/45 text-emerald-100'"
                                class="mt-2 px-4 py-3 rounded-xl border flex items-center justify-between shadow-sm"
                            >
                                <span class="text-xs font-semibold" x-text="(detail?.booking.remaining_amount || 0) > 0 ? 'ยอดคงเหลือต้องชำระ (Total Due)' : 'ชำระครบเรียบร้อยแล้ว ✓'"></span>
                                <span class="text-lg font-bold tabular-nums" x-text="formatBaht(detail?.booking.remaining_amount)"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- TAB 3: ADD-ONS & DAMAGE EVENTS --}}
            <div x-show="detailTab === 'charges'" x-cloak class="space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    {{-- Left: Add from Add-ons Catalog (Editable Price) --}}
                    <form
                        method="POST"
                        :action="detail?.booking.charge_add_url"
                        @submit.prevent="submitAjaxForm($event)"
                        :class="isDetailLocked() ? 'opacity-50 pointer-events-none select-none' : ''"
                        class="p-4 rounded-2xl bg-[#0E0E13] border border-white/[0.08] space-y-3"
                    >
                        @csrf
                        <input type="hidden" name="category" value="addon">
                        <fieldset :disabled="isDetailLocked()" class="contents">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xs font-semibold text-white">เพิ่มบริการเสริม (จากแค็ตตาล็อก)</h3>
                                <a href="{{ route('admin.addons.index') }}" class="text-[11px] text-[#C4B5FD] hover:underline">ตั้งค่าราคา</a>
                            </div>

                            <div>
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">เลือกบริการเสริม *</label>
                                <select name="addon_id" x-model="chargeCatalogAddonId" @change="onSelectCatalogAddon()" required class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                    <option value="">-- เลือกบริการ --</option>
                                    <template x-for="a in (detail?.addons_catalog || [])" :key="a.id">
                                        <option :value="String(a.id)" x-text="a.name + ' (฿' + Number(a.price).toLocaleString() + '/' + a.charge_type_label + ')'"></option>
                                    </template>
                                </select>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[10px] text-[#8E8E9E] mb-1">จำนวน *</label>
                                    <input type="number" name="quantity" x-model="chargeCatalogQty" min="1" max="50" required class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-[#8E8E9E] mb-1">ราคา/หน่วย (แก้ไขได้)</label>
                                    <input type="number" name="unit_price" x-model="chargeCatalogPrice" step="0.01" min="0.01" placeholder="ตามแค็ตตาล็อก" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">หมายเหตุ</label>
                                <input type="text" name="note" maxlength="500" placeholder="เช่น ขอเพิ่มคืนที่ 2" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>

                            <label x-show="detail?.booking.line_user_name" class="flex items-center gap-2 text-[11px] text-[#C8C8D4] cursor-pointer">
                                <input type="checkbox" name="notify_customer" value="1" class="rounded border-white/20 bg-[#13131A] text-[#A78BFA] focus:ring-0">
                                <span>ส่งแจ้งยอดใหม่เข้าแชท LINE ลูกค้า</span>
                            </label>

                            <button type="submit" :disabled="ajaxBusy || isDetailLocked()" class="w-full py-2 px-3 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold">
                                + เพิ่มบริการเสริมเข้าบิล
                            </button>
                        </fieldset>
                    </form>

                    {{-- Right: Record Damage / Incident Charge (Allowed even after Check-out, blocked only when Cancelled) --}}
                    <form
                        method="POST"
                        :action="detail?.booking.charge_add_url"
                        enctype="multipart/form-data"
                        @submit.prevent="submitAjaxForm($event)"
                        :class="detail?.booking.booking_status === 4 ? 'opacity-50 pointer-events-none select-none' : ''"
                        class="p-4 rounded-2xl bg-[#0E0E13] border border-rose-500/25 space-y-3"
                    >
                        @csrf
                        <fieldset :disabled="detail?.booking.booking_status === 4" class="contents">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-semibold text-rose-300">บันทึกค่าเสียหาย / ค่าใช้จ่ายหน้างาน (Damage Event)</h3>
                                <span class="text-[10px] text-[#8E8E9E]">คืนกุญแจ / เช็กเอาต์</span>
                            </div>

                            {{-- Quick Preset Chips --}}
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="damageTitle = 'คีย์การ์ดหาย'" class="px-2 py-0.5 rounded-md bg-white/[0.06] hover:bg-white/[0.12] text-[10px] text-[#D4D4DD]">คีย์การ์ดหาย</button>
                                <button type="button" @click="damageTitle = 'ผ้าปูที่นอน / ผ้าเช็ดตัวเปื้อนเสียหาย'" class="px-2 py-0.5 rounded-md bg-white/[0.06] hover:bg-white/[0.12] text-[10px] text-[#D4D4DD]">ผ้าปูเปื้อน</button>
                                <button type="button" @click="damageTitle = 'อุปกรณ์ในห้องพักชำรุด'" class="px-2 py-0.5 rounded-md bg-white/[0.06] hover:bg-white/[0.12] text-[10px] text-[#D4D4DD]">ของชำรุด</button>
                                <button type="button" @click="damageTitle = 'ค่าบริการเช็กเอาต์เกินเวลา'" class="px-2 py-0.5 rounded-md bg-white/[0.06] hover:bg-white/[0.12] text-[10px] text-[#D4D4DD]">เช็กเอาต์เลท</button>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div class="sm:col-span-2">
                                    <label class="block text-[10px] text-[#8E8E9E] mb-1">รายการ *</label>
                                    <input type="text" name="title_snapshot" x-model="damageTitle" required maxlength="180" placeholder="เช่น ผ้าปูเปื้อน / ของชำรุด" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-rose-400 focus:ring-0">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-[#8E8E9E] mb-1">หมวดหมู่ *</label>
                                    <select name="category" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-rose-400 focus:ring-0">
                                        <option value="damage">ค่าเสียหาย / ปรับ</option>
                                        <option value="other">ค่าใช้จ่ายอื่น</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[10px] text-[#8E8E9E] mb-1">จำนวน *</label>
                                    <input type="number" name="quantity" value="1" min="1" max="50" required class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-rose-400 focus:ring-0">
                                </div>
                                <div>
                                    <label class="block text-[10px] text-[#8E8E9E] mb-1">ราคา/หน่วย (฿) *</label>
                                    <input type="number" name="unit_price" step="0.01" min="0.01" required placeholder="500.00" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-rose-400 focus:ring-0">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[10px] text-[#8E8E9E] mb-1">รายละเอียดเพิ่มเติม / แนบรูปหลักฐาน (ไม่บังคับ)</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <input type="text" name="note" maxlength="500" placeholder="รายละเอียดความเสียหาย" class="w-full px-3 py-1.5 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-rose-400 focus:ring-0">
                                    <input type="file" name="evidence" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-[#9D9DAE] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-white/[0.08] file:text-white hover:file:bg-white/[0.14]">
                                </div>
                            </div>

                            <label x-show="detail?.booking.line_user_name" class="flex items-center gap-2 text-[11px] text-[#C8C8D4] cursor-pointer">
                                <input type="checkbox" name="notify_customer" value="1" class="rounded border-white/20 bg-[#13131A] text-rose-400 focus:ring-0">
                                <span>ส่งบิลแจ้งค่าเสียหายเข้าแชท LINE ลูกค้า</span>
                            </label>

                            <button type="submit" :disabled="ajaxBusy || detail?.booking.booking_status === 4" class="w-full py-2 px-3 rounded-xl bg-rose-500 hover:bg-rose-400 disabled:opacity-50 text-white text-xs font-semibold">
                                + บันทึกรายการเข้าบิล
                            </button>
                        </fieldset>
                    </form>
                </div>

                {{-- Recorded Charges List --}}
                <div class="space-y-2.5">
                    <h3 class="text-xs font-semibold text-[#D4D4DD]">รายการเพิ่มเติมในบิล (<span x-text="detail?.charges?.length || 0"></span>)</h3>
                    <template x-if="detail && (!detail.charges || detail.charges.length === 0)">
                        <div class="p-5 rounded-xl bg-[#0E0E13] border border-white/[0.06] text-center text-xs text-[#7D7D8E]">
                            ยังไม่มีบริการเสริมหรือค่าเสียหายเพิ่มเติมสำหรับใบจองนี้
                        </div>
                    </template>
                    <template x-for="ch in (detail?.charges || [])" :key="ch.id">
                        <div class="p-3 rounded-xl bg-[#0E0E13] border border-white/[0.08] flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <button
                                    x-show="ch.has_evidence"
                                    type="button"
                                    @click="slipLightboxUrl = ch.evidence_url"
                                    class="w-10 h-10 rounded-lg overflow-hidden border border-white/15 shrink-0"
                                    title="คลิกดูรูปหลักฐาน"
                                >
                                    <img :src="ch.evidence_url" alt="Evidence" class="w-full h-full object-cover">
                                </button>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="px-2 py-0.5 rounded text-[10px] font-semibold"
                                            :class="ch.category === 'damage' ? 'bg-rose-500/20 text-rose-300' : (ch.category === 'addon' ? 'bg-sky-500/15 text-sky-300' : 'bg-white/[0.07] text-[#C8C8D4]')"
                                            x-text="ch.category_label"
                                        ></span>
                                        <p class="text-xs font-semibold text-white truncate" x-text="ch.title"></p>
                                    </div>
                                    <p class="text-[11px] text-[#8E8E9E] mt-0.5" x-text="formatBaht(ch.unit_price) + ' × ' + ch.quantity + (ch.nights_multiplier > 1 ? ' × ' + ch.nights_multiplier + ' คืน' : '') + (ch.note ? ' · ' + ch.note : '') + ' · โดย ' + ch.created_by"></p>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <span class="text-sm font-semibold tabular-nums" :class="ch.category === 'damage' ? 'text-rose-300' : 'text-emerald-300'" x-text="'+' + formatBaht(ch.total_price)"></span>
                                <button
                                    x-show="ch.can_remove"
                                    type="button"
                                    :disabled="ajaxBusy"
                                    @click="removeChargeAjax(ch)"
                                    class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 text-[11px] font-medium"
                                >ลบ</button>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            {{-- TAB 4: STATUS & MOVE ROOM UNIT (AJAX) --}}
            <div x-show="detailTab === 'manage'" x-cloak class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <form method="POST" :action="detail?.booking.status_url" @submit.prevent="submitStatusForm($event)" class="p-4 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-3">
                    @csrf
                    @method('PATCH')
                    <h3 class="text-xs font-semibold text-white">อัปเดตสถานะการเข้าพัก</h3>

                    <div>
                        <label class="block text-[11px] text-[#C8C8D4] mb-1">สถานะใบจอง</label>
                        <select name="booking_status" x-model="statusDraft" class="w-full px-3 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            <option value="0">0 — รอยืนยัน</option>
                            <option value="1">1 — ยืนยันแล้ว</option>
                            <option value="2" :disabled="detail?.booking.booking_status === 4">2 — เช็กอินแล้ว (เข้าพัก)</option>
                            <option value="3" :disabled="detail?.booking.booking_status === 4">3 — เช็กเอาต์แล้ว</option>
                            <option value="4">4 — ยกเลิกใบจอง</option>
                        </select>
                        <p x-show="isDetailLocked()" x-cloak class="text-[11px] text-amber-300/90 mt-1.5">
                            * เปลี่ยนกลับเป็น "รอยืนยัน" หรือ "ยืนยันแล้ว" เพื่อกลับมาใช้งานใบจองนี้ (ระบบจะตรวจว่าห้องยังว่าง)
                        </p>
                    </div>

                    <div x-show="String(statusDraft) === '4'">
                        <label class="block text-[11px] text-rose-300 mb-1">เหตุผลการยกเลิก *</label>
                        <input type="text" name="cancel_reason" :required="String(statusDraft) === '4'" placeholder="ระบุเหตุผล (เช่น ลูกค้าขอยกเลิก / หมดเวลาชำระเงิน)" class="w-full px-3 py-2 rounded-xl bg-[#13131A] border border-rose-500/30 text-xs text-white focus:border-rose-400 focus:ring-0">
                    </div>

                    <button type="submit" :disabled="ajaxBusy" class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] disabled:opacity-50 text-[#0B0B0F] text-xs font-semibold">
                        <span x-text="ajaxBusy ? 'กำลังบันทึก...' : 'บันทึกสถานะ'"></span>
                    </button>
                </form>

                <form
                    method="POST"
                    :action="detail?.booking.move_url"
                    @submit.prevent="submitAjaxForm($event)"
                    :class="isDetailLocked() ? 'opacity-50 pointer-events-none select-none' : ''"
                    class="p-4 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-3 transition-opacity"
                >
                    @csrf
                    @method('PATCH')
                    <fieldset :disabled="isDetailLocked()" class="contents">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-xs font-semibold text-white">ย้ายเลขห้อง (เฉพาะเลขห้องที่ว่างในช่วงวันเข้าพัก)</h3>
                        <span x-show="isDetailLocked()" class="px-2 py-0.5 rounded-md bg-rose-500/15 text-rose-300 text-[10px] font-medium">ล็อก</span>
                    </div>

                    <div>
                        <label class="block text-[11px] text-[#C8C8D4] mb-1">เลือกเลขห้องปลายทาง</label>
                        <select name="room_unit_id" x-model="moveDestinationUnitId" class="w-full px-3 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                            <template x-for="u in (detail?.movable_units || [])" :key="u.id">
                                <option :value="String(u.id)" x-text="'ห้อง ' + u.room_number + ' (' + u.room_name + ' · ฿' + Number(u.price_per_night || 0).toLocaleString() + ')' + (u.is_current ? ' — ปัจจุบัน' : (u.is_same_room_type ? '' : ' — ต่างประเภท'))"></option>
                            </template>
                        </select>
                    </div>

                    <div x-show="isCrossRoomMove()" x-cloak class="p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 space-y-2">
                        <label class="flex items-start gap-2 cursor-pointer text-[11px] text-amber-200">
                            <input type="checkbox" name="allow_cross_room" value="1" x-model="moveAllowCrossRoom" class="mt-0.5 rounded bg-[#0E0E13] border-amber-400/50 text-[#A78BFA]">
                            <span>ยืนยันย้ายข้ามประเภทห้อง (อัปเดตชื่อประเภทห้องเป็นห้องใหม่)</span>
                        </label>
                        <label class="flex items-start gap-2 cursor-pointer text-[11px] text-[#D4D4DD]">
                            <input type="checkbox" name="recalculate_price" value="1" x-model="moveRecalculatePrice" :disabled="!moveAllowCrossRoom" class="mt-0.5 rounded bg-[#0E0E13] border-white/25 text-[#A78BFA]">
                            <span>คำนวณราคาคืนละ &amp; ยอดรวมใหม่ตามประเภทห้องปลายทาง</span>
                        </label>
                    </div>

                    <div class="pt-1">
                        <label class="block text-[11px] text-[#C8C8D4] mb-1">หมายเหตุการย้ายห้อง</label>
                        <input type="text" name="note" placeholder="เช่น ลูกค้าขอชั้นล่าง / ซ่อมแอร์ห้องเดิม" class="w-full px-3 py-2 rounded-xl bg-[#13131A] border border-white/[0.09] text-xs text-white focus:border-sky-400 focus:ring-0">
                    </div>

                    <div class="pt-1">
                        <button type="submit" :disabled="ajaxBusy || isDetailLocked() || (isCrossRoomMove() && !moveAllowCrossRoom)" class="px-4 py-2 rounded-xl bg-sky-500/20 hover:bg-sky-500/30 disabled:opacity-50 border border-sky-400/40 text-xs font-semibold text-sky-200 transition-colors">
                            <span x-text="ajaxBusy ? 'กำลังย้าย...' : 'ยืนยันย้ายเลขห้อง'"></span>
                        </button>
                    </div>
                    </fieldset>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- Slip Fullscreen Lightbox --}}
<div
    x-show="slipLightboxUrl"
    x-cloak
    class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm"
    @click.self="slipLightboxUrl = null"
>
    <div class="relative max-w-2xl max-h-[90vh]">
        <button type="button" @click="slipLightboxUrl = null" class="absolute -top-10 right-0 px-3 py-1 rounded-lg bg-white/10 text-xs text-white hover:bg-white/20">ปิด ✕</button>
        <img :src="slipLightboxUrl" alt="Slip Full" class="max-h-[85vh] rounded-xl border border-white/15 shadow-2xl object-contain">
    </div>
</div>
