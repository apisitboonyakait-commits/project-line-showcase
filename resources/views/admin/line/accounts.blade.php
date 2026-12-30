@extends('layouts.admin', ['activeNav' => 'line_accounts', 'pageTitle' => 'บัญชีรับโอน (LINE)'])

@section('title', 'บัญชีรับโอน (ตรวจสลิป)')

@section('content')
    <div
        class="max-w-5xl mx-auto space-y-6"
        x-data="{
            addOpen: false,
            editOpen: false,
            editForm: {
                id: null,
                action: '',
                bank_name: '',
                bank_code: '',
                account_name_th: '',
                account_name_en: '',
                account_number: '',
                is_promptpay: false,
            },
            openEdit(acc, actionUrl) {
                this.editForm = {
                    id: acc.id,
                    action: actionUrl,
                    bank_name: acc.bank_name || '',
                    bank_code: acc.bank_code || '',
                    account_name_th: acc.account_name_th || '',
                    account_name_en: acc.account_name_en || '',
                    account_number: acc.account_number || '',
                    is_promptpay: Boolean(acc.is_promptpay),
                };
                this.editOpen = true;
            },
            async confirmWithPassword(formEl) {
                const title = formEl.dataset.confirmTitle || 'ยืนยันการทำรายการ?';
                const message = formEl.dataset.confirmMessage || '';
                const confirmText = formEl.dataset.confirmBtn || 'ยืนยัน';
                const isDanger = formEl.dataset.confirmDanger === '1';

                const { value: password, isConfirmed } = await window.adminSwal({
                    title,
                    text: message,
                    icon: isDanger ? 'warning' : 'question',
                    input: 'password',
                    inputLabel: 'ยืนยันรหัสผ่านแอดมิน',
                    inputPlaceholder: 'กรอกรหัสผ่านบัญชีแอดมินปัจจุบัน',
                    inputAttributes: { autocomplete: 'current-password', autocapitalize: 'off' },
                    showCancelButton: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'ยกเลิก',
                    iconColor: isDanger ? '#FB7185' : '#A78BFA',
                    confirmButtonColor: isDanger ? '#E11D48' : '#7C3AED',
                    customClass: {
                        input: 'bg-[#0E0E13] border border-white/15 rounded-xl text-sm text-white',
                    },
                    inputValidator: (val) => (!val || !val.trim()) ? 'กรุณากรอกรหัสผ่านแอดมินเพื่อยืนยัน' : null,
                });

                if (isConfirmed && password) {
                    const pwdInput = formEl.querySelector('input[name=admin_password]');
                    if (pwdInput) {
                        pwdInput.value = password;
                        formEl.submit();
                    }
                }
            }
        }"
    >
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-xl font-semibold text-white">บัญชีรับโอน &amp; ตรวจปลายทางสลิป</h1>
                <p class="text-xs text-[#9D9DAE] mt-1">
                    กำหนดได้สูงสุด <strong class="text-[#C4B5FD]">{{ $maxAccounts }} บัญชี</strong> — ใช้แสดงให้ลูกค้าโอนใน LINE และให้ระบบตรวจสอบปลายทางสลิปอัตโนมัติ
                </p>
            </div>

            @if ($canAddMore)
                <button
                    type="button"
                    @click="addOpen = true"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors shrink-0"
                >
                    <span>+ เพิ่มบัญชีรับโอน ({{ $accounts->count() }}/{{ $maxAccounts }})</span>
                </button>
            @else
                <span class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-white/[0.05] border border-white/10 text-xs text-[#9D9DAE] shrink-0">
                    ครบโควตาสูงสุด {{ $maxAccounts }}/{{ $maxAccounts }} บัญชีแล้ว
                </span>
            @endif
        </div>

        {{-- Flash & Validation Alerts --}}
        @if (session('status'))
            <div class="px-4 py-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs sm:text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs sm:text-sm text-rose-200 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Critical Warning when 0 active accounts --}}
        @if ($activeCount === 0)
            <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/35 flex items-start gap-3">
                <span class="mt-0.5 text-rose-400 text-base">⚠️</span>
                <div class="text-xs text-rose-200 leading-relaxed">
                    <p class="font-semibold text-rose-100">ยังไม่มีบัญชีรับโอนที่เปิดใช้งาน (0 บัญชี)</p>
                    <p class="mt-0.5 text-rose-200/80">
                        ระหว่างนี้ระบบตรวจสลิปจะไม่สามารถเทียบชื่อหรือเลขบัญชีปลายทางบนสลิปได้ และจะแจ้งเตือนสถานะ <strong>รอตรวจละเอียด (Suspect)</strong> ทุกใบเพื่อให้แอดมินตรวจสอบด้วยตนเอง กรุณาเพิ่มหรือเปิดใช้งานอย่างน้อย 1 บัญชี
                    </p>
                </div>
            </div>
        @endif

        {{-- Account Cards (Max 2) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($accounts as $index => $account)
                @php
                    $isLastActive = $account->is_active && $activeCount === 1;
                @endphp
                <div class="rounded-2xl bg-[#13131A] border {{ $account->is_active ? 'border-white/[0.1]' : 'border-white/[0.05] opacity-75' }} p-5 flex flex-col justify-between gap-5">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-start gap-3">
                                @if ($account->resolveLogoUrl())
                                    <img src="{{ $account->resolveLogoUrl() }}" alt="{{ $account->bank_name }}" class="w-11 h-11 rounded-xl object-contain bg-white/95 p-1 border border-white/15 shrink-0">
                                @else
                                    <span class="w-11 h-11 rounded-xl bg-[#A78BFA]/15 border border-[#A78BFA]/30 text-[#DDD6FE] font-bold text-xs inline-flex items-center justify-center shrink-0">
                                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($account->bank_code ?: 'BK', 0, 4)) }}
                                    </span>
                                @endif
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-md bg-[#A78BFA]/15 text-[#DDD6FE] text-[10px] font-semibold">
                                            บัญชีที่ {{ $index + 1 }}
                                        </span>
                                        @if ($account->is_promptpay)
                                            <span class="px-2 py-0.5 rounded-md bg-sky-500/15 text-sky-300 text-[10px] font-medium">
                                                พร้อมเพย์
                                            </span>
                                        @endif
                                        @if ($account->bank_code)
                                            <span class="px-2 py-0.5 rounded-md bg-white/[0.06] text-[#B8B8C7] text-[10px] font-mono">
                                                {{ $account->bank_code }}
                                            </span>
                                        @endif
                                    </div>
                                    <h2 class="text-base font-semibold text-white mt-2">{{ $account->bank_name }}</h2>
                                </div>
                            </div>

                            <span class="px-2.5 py-1 rounded-full text-[11px] font-medium {{ $account->is_active ? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30' : 'bg-zinc-500/15 text-zinc-400 border border-white/10' }}">
                                {{ $account->is_active ? 'เปิดใช้งาน' : 'ปิดชั่วคราว' }}
                            </span>
                        </div>

                        <div class="rounded-xl bg-[#0E0E13] border border-white/[0.06] p-4 space-y-2">
                            <div>
                                <p class="text-[10px] uppercase tracking-wider text-[#7D7D8E]">เลขที่บัญชี / พร้อมเพย์</p>
                                <p class="text-lg font-mono font-semibold text-[#F4F4F6] tracking-wide mt-0.5">{{ $account->account_number }}</p>
                            </div>
                            <div class="pt-2 border-t border-white/[0.06] grid grid-cols-1 gap-1.5 text-xs">
                                <div>
                                    <span class="text-[#7D7D8E]">ชื่อบัญชี (TH):</span>
                                    <span class="text-[#E4E4EC] font-medium ml-1">{{ $account->account_name_th }}</span>
                                </div>
                                @if ($account->account_name_en)
                                    <div>
                                        <span class="text-[#7D7D8E]">ชื่อบัญชี (EN):</span>
                                        <span class="text-[#C8C8D6] ml-1">{{ $account->account_name_en }}</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if ($isLastActive)
                            <p class="text-[11px] text-amber-300/90 flex items-center gap-1.5">
                                <span>🔒</span>
                                <span>บัญชีหลักเพียงบัญชีเดียวที่ใช้เทียบปลายทางสลิปอยู่ในขณะนี้</span>
                            </p>
                        @endif
                    </div>

                    {{-- Protected Actions (Require admin password re-authentication) --}}
                    <div class="pt-3 border-t border-white/[0.07] flex items-center justify-between gap-2 flex-wrap">
                        <button
                            type="button"
                            @click="openEdit(@js($account->only(['id', 'bank_name', 'bank_code', 'account_name_th', 'account_name_en', 'account_number', 'is_promptpay'])), '{{ route('admin.line.accounts.update', $account) }}')"
                            class="px-3 py-1.5 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] text-xs text-white font-medium transition-colors"
                        >
                            แก้ไขบัญชี
                        </button>

                        <div class="flex items-center gap-2">
                            <form
                                method="POST"
                                action="{{ route('admin.line.accounts.toggle', $account) }}"
                                data-confirm-title="{{ $account->is_active ? 'ยืนยันปิดใช้งานบัญชี?' : 'ยืนยันเปิดใช้งานบัญชี?' }}"
                                data-confirm-message="{{ $isLastActive ? '⚠️ นี่คือบัญชีเดียวที่เปิดใช้อยู่ หากปิดระบบจะไม่สามารถเทียบปลายทางสลิปได้และแจ้งเตือนรอตรวจละเอียดทุกใบ' : 'กรุณากรอกรหัสผ่านแอดมินเพื่อเปลี่ยนสถานะบัญชีรับโอน' }}"
                                data-confirm-btn="{{ $account->is_active ? 'ยืนยันปิดใช้งาน' : 'ยืนยันเปิดใช้งาน' }}"
                                data-confirm-danger="{{ $isLastActive ? '1' : '0' }}"
                                @submit.prevent="confirmWithPassword($el)"
                            >
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="admin_password" value="">
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-lg border text-xs font-medium transition-colors {{ $account->is_active ? 'border-amber-500/35 text-amber-300 hover:bg-amber-500/15' : 'border-emerald-500/35 text-emerald-300 hover:bg-emerald-500/15' }}"
                                >
                                    {{ $account->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}
                                </button>
                            </form>

                            <form
                                method="POST"
                                action="{{ route('admin.line.accounts.destroy', $account) }}"
                                data-confirm-title="ยืนยันลบบัญชีรับโอน?"
                                data-confirm-message="{{ $isLastActive ? '⚠️ คำเตือน: นี่คือบัญชีรับโอนใบสุดท้ายที่เปิดใช้งาน หากลบออกระบบจะไม่สามารถเทียบปลายทางสลิปได้จนกว่าจะเพิ่มใหม่' : 'บัญชีนี้จะถูกถอดออกจากหน้าโอนเงินและการตรวจสลิป (ต้องยืนยันรหัสผ่านแอดมิน)' }}"
                                data-confirm-btn="ยืนยันลบบัญชี"
                                data-confirm-danger="1"
                                @submit.prevent="confirmWithPassword($el)"
                            >
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="admin_password" value="">
                                <button
                                    type="submit"
                                    class="px-3 py-1.5 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs text-rose-300 font-medium transition-colors"
                                >
                                    ลบ
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 rounded-2xl bg-[#13131A] border border-dashed border-white/15 p-10 text-center space-y-3">
                    <p class="text-sm font-medium text-white">ยังไม่ได้เพิ่มบัญชีรับโอนของโรงแรม</p>
                    <p class="text-xs text-[#9D9DAE]">เพิ่มบัญชีธนาคารหรือพร้อมเพย์ได้สูงสุด {{ $maxAccounts }} บัญชี เพื่อใช้แสดงใน LINE LIFF และตรวจปลายทางสลิป</p>
                    <button
                        type="button"
                        @click="addOpen = true"
                        class="inline-flex items-center px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors"
                    >
                        + เพิ่มบัญชีแรก
                    </button>
                </div>
            @endforelse
        </div>

        {{-- Security Explanation Card --}}
        <div class="rounded-2xl bg-[#13131A] border border-white/[0.07] p-5 text-xs text-[#9D9DAE] space-y-1.5">
            <p class="text-white font-medium">มาตรการป้องกันความผิดพลาดในการจัดการบัญชีรับเงิน</p>
            <p>• จำกัดสูงสุด <strong class="text-white">{{ $maxAccounts }} บัญชี</strong> (เช่น บัญชีธนาคารหลัก + บัญชีสำรอง/พร้อมเพย์)</p>
            <p>• การ <strong class="text-white">แก้ไข / ปิดใช้งาน / ลบ</strong> ทุกครั้งต้องยืนยันรหัสผ่านแอดมินซ้ำ เพื่อกันกดพลาดหรือการแอบเปลี่ยนเลขบัญชี</p>
            <p>• กรณีสลิปโอนไปบัญชีอื่นที่ไม่ตรงกับรายการด้านบน ระบบจะติดธง <strong class="text-amber-300">รอตรวจละเอียด (Suspect)</strong> แจ้งเตือนแอดมินตรวจสอบก่อนอนุมัติ</p>
        </div>

        {{-- Modal: Add Bank Account --}}
        <div x-show="addOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
            <div @click.outside="addOpen = false" class="w-full max-w-lg rounded-2xl bg-[#14141C] border border-white/10 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-white/[0.07] flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white">เพิ่มบัญชีรับโอนใหม่</h3>
                    <button type="button" @click="addOpen = false" class="text-[#8E8E9E] hover:text-white text-lg leading-none">&times;</button>
                </div>
                <form method="POST" action="{{ route('admin.line.accounts.store') }}" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs text-[#B8B8C7] mb-1">ชื่อธนาคาร / ช่องทาง *</label>
                            <input type="text" name="bank_name" required placeholder="เช่น ธนาคารกสิกรไทย" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white focus:border-[#A78BFA] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-[#B8B8C7] mb-1">รหัสย่อ</label>
                            <input type="text" name="bank_code" placeholder="KBANK" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white uppercase focus:border-[#A78BFA] focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">เลขที่บัญชี / หมายเลขพร้อมเพย์ *</label>
                        <input type="text" name="account_number" required placeholder="เช่น 123-4-56789-0 หรือ 08x-xxx-xxxx" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white font-mono focus:border-[#A78BFA] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">ชื่อบัญชี (ภาษาไทย) * <span class="text-[#7D7D8E]">— ใช้เทียบกับสลิป</span></label>
                        <input type="text" name="account_name_th" required placeholder="เช่น บจก. ออเรเลีย โคฟ" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white focus:border-[#A78BFA] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">ชื่อบัญชี (ภาษาอังกฤษ) <span class="text-[#7D7D8E]">— เผื่อลูกค้าใช้แอปธนาคารภาษาอังกฤษ</span></label>
                        <input type="text" name="account_name_en" placeholder="e.g. Aurelia Cove Co., Ltd." class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white focus:border-[#A78BFA] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">รูปโลโก้ธนาคาร (ไม่บังคับ)</label>
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-[#9D9DAE] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-white/[0.08] file:text-white hover:file:bg-white/[0.14]">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#D4D4DD] cursor-pointer">
                        <input type="checkbox" name="is_promptpay" value="1" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA] focus:ring-0">
                        <span>เป็นหมายเลขพร้อมเพย์ (PromptPay)</span>
                    </label>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="addOpen = false" class="px-4 py-2 rounded-xl bg-white/[0.06] text-xs text-[#D4D4DD] hover:bg-white/[0.1]">ยกเลิก</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">บันทึกบัญชี</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Edit Bank Account (Requires admin password) --}}
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm">
            <div @click.outside="editOpen = false" class="w-full max-w-lg rounded-2xl bg-[#14141C] border border-white/10 shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-white/[0.07] flex items-center justify-between">
                    <h3 class="text-sm font-semibold text-white">แก้ไขบัญชีรับโอน (ต้องยืนยันรหัสผ่านแอดมิน)</h3>
                    <button type="button" @click="editOpen = false" class="text-[#8E8E9E] hover:text-white text-lg leading-none">&times;</button>
                </div>
                <form method="POST" :action="editForm.action" enctype="multipart/form-data" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs text-[#B8B8C7] mb-1">ชื่อธนาคาร *</label>
                            <input type="text" name="bank_name" x-model="editForm.bank_name" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white focus:border-[#A78BFA] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs text-[#B8B8C7] mb-1">รหัสย่อ</label>
                            <input type="text" name="bank_code" x-model="editForm.bank_code" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white uppercase focus:border-[#A78BFA] focus:outline-none">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">เลขที่บัญชี / หมายเลขพร้อมเพย์ *</label>
                        <input type="text" name="account_number" x-model="editForm.account_number" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white font-mono focus:border-[#A78BFA] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">ชื่อบัญชี (ภาษาไทย) *</label>
                        <input type="text" name="account_name_th" x-model="editForm.account_name_th" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white focus:border-[#A78BFA] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">ชื่อบัญชี (ภาษาอังกฤษ)</label>
                        <input type="text" name="account_name_en" x-model="editForm.account_name_en" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/10 text-xs text-white focus:border-[#A78BFA] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs text-[#B8B8C7] mb-1">เปลี่ยนรูปโลโก้ธนาคาร (เว้นว่างเพื่อใช้รูปเดิม)</label>
                        <input type="file" name="logo" accept="image/jpeg,image/png,image/webp" class="w-full text-[11px] text-[#9D9DAE] file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:bg-white/[0.08] file:text-white hover:file:bg-white/[0.14]">
                    </div>
                    <label class="inline-flex items-center gap-2 text-xs text-[#D4D4DD] cursor-pointer">
                        <input type="checkbox" name="is_promptpay" value="1" x-model="editForm.is_promptpay" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA] focus:ring-0">
                        <span>เป็นหมายเลขพร้อมเพย์ (PromptPay)</span>
                    </label>

                    <div class="pt-3 border-t border-white/[0.08]">
                        <label class="block text-xs text-amber-300 font-medium mb-1">ยืนยันรหัสผ่านแอดมิน *</label>
                        <input type="password" name="admin_password" required autocomplete="current-password" placeholder="กรอกรหัสผ่านแอดมินเพื่อบันทึกการเปลี่ยนแปลง" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-amber-500/35 text-xs text-white focus:border-amber-400 focus:outline-none">
                    </div>

                    <div class="pt-2 flex justify-end gap-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl bg-white/[0.06] text-xs text-[#D4D4DD] hover:bg-white/[0.1]">ยกเลิก</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">ยืนยันแก้ไขบัญชี</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
