@extends('layouts.admin', ['activeNav' => 'addons', 'pageTitle' => 'บริการเสริม & ราคา'])

@section('title', 'จัดการบริการเสริม & ราคา')

@section('content')
    <div
        class="max-w-5xl mx-auto space-y-6"
        x-data="{
            createOpen: false,
            createIcon: 'bed',
            editOpen: false,
            editForm: {
                action: '',
                name: '',
                icon: 'tag',
                description: '',
                price: 0,
                charge_type: 'per_booking',
                max_quantity: 5,
                show_on_liff: true,
                is_active: true,
            },
            openEdit(addon, actionUrl) {
                this.editForm = {
                    action: actionUrl,
                    name: addon.name || '',
                    icon: addon.icon || 'tag',
                    description: addon.description || '',
                    price: Number(addon.price || 0),
                    charge_type: addon.charge_type || 'per_booking',
                    max_quantity: Number(addon.max_quantity || 5),
                    show_on_liff: Boolean(addon.show_on_liff),
                    is_active: Boolean(addon.is_active),
                };
                this.editOpen = true;
            }
        }"
    >
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-semibold text-white">บริการเสริม &amp; ราคาเพิ่มเติม</h1>
                <p class="text-xs sm:text-sm text-[#8E8E9E] mt-1">
                    ตั้งชื่อและราคาบริการเสริม (เช่น เตียงเสริม อาหารเช้า รถรับ–ส่ง) เพื่อใช้คำนวณบิลหลังบ้านและกำหนดรายการที่แสดงบน LINE LIFF
                </p>
            </div>

            <button
                type="button"
                @click="createOpen = true"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors shadow-sm"
            >
                + เพิ่มบริการเสริม
            </button>
        </div>

        @if (session('status'))
            <div class="p-3.5 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-emerald-300 text-xs sm:text-sm">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-3.5 rounded-xl bg-rose-500/15 border border-rose-500/30 text-rose-300 text-xs sm:text-sm space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Summary KPIs --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="p-4 rounded-2xl bg-[#13131A] border border-white/[0.08]">
                <p class="text-xs text-[#8E8E9E]">รายการบริการเสริมทั้งหมด</p>
                <p class="text-2xl font-semibold text-white tabular-nums mt-1">{{ $addons->count() }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-[#13131A] border border-emerald-500/20">
                <p class="text-xs text-emerald-300/80">เปิดใช้งานอยู่</p>
                <p class="text-2xl font-semibold text-emerald-300 tabular-nums mt-1">{{ $addons->where('is_active', true)->count() }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-[#13131A] border border-[#A78BFA]/25">
                <p class="text-xs text-[#DDD6FE]/80">แสดงให้ลูกค้าติ๊กบน LINE LIFF</p>
                <p class="text-2xl font-semibold text-[#DDD6FE] tabular-nums mt-1">{{ $addons->where('is_active', true)->where('show_on_liff', true)->count() }}</p>
            </div>
        </div>

        {{-- Add-ons List --}}
        <div class="rounded-2xl bg-[#13131A] border border-white/[0.08] overflow-hidden">
            @if ($addons->isEmpty())
                <div class="p-10 text-center space-y-2">
                    <p class="text-sm font-medium text-white">ยังไม่มีรายการบริการเสริมในระบบ</p>
                    <p class="text-xs text-[#7D7D8E]">กด "+ เพิ่มบริการเสริม" เพื่อตั้งค่าบริการและราคาที่ปรับเปลี่ยนได้ตลอดเวลา</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="border-b border-white/[0.07] bg-[#0E0E13] text-[11px] uppercase tracking-wider text-[#7D7D8E]">
                                <th class="py-3 px-4">รายการบริการ</th>
                                <th class="py-3 px-4">ราคา / วิธีคิด</th>
                                <th class="py-3 px-4">จำกัดจำนวน</th>
                                <th class="py-3 px-4">LINE LIFF</th>
                                <th class="py-3 px-4">สถานะ</th>
                                <th class="py-3 px-4 text-right">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/[0.06] text-xs">
                            @foreach ($addons as $addon)
                                <tr class="hover:bg-white/[0.02] transition-colors">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-3">
                                            <span class="w-9 h-9 rounded-xl bg-[#0E0E13] border border-white/[0.08] text-[#D6BE9B] inline-flex items-center justify-center shrink-0">
                                                <x-icon :name="$addon->icon ?: 'tag'" class="w-5 h-5" stroke="1.35" />
                                            </span>
                                            <div>
                                                <p class="font-semibold text-white">{{ $addon->name }}</p>
                                                @if ($addon->description)
                                                    <p class="text-[11px] text-[#8E8E9E] mt-0.5">{{ $addon->description }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
                                        <span class="text-sm font-semibold text-emerald-300 tabular-nums">฿{{ number_format((float) $addon->price, 2) }}</span>
                                        <span class="ml-1.5 px-2 py-0.5 rounded-md text-[10px] font-medium {{ $addon->charge_type === 'per_night' ? 'bg-sky-500/15 text-sky-300' : 'bg-white/[0.06] text-[#C8C8D4]' }}">
                                            {{ $addon->chargeTypeLabel() }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4 text-[#C8C8D4] tabular-nums">สูงสุด {{ $addon->max_quantity }}</td>
                                    <td class="py-3.5 px-4">
                                        <form method="POST" action="{{ route('admin.addons.toggle-liff', $addon) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors {{ $addon->show_on_liff
                                                    ? 'bg-[#A78BFA]/15 border-[#A78BFA]/35 text-[#DDD6FE] hover:bg-[#A78BFA]/25'
                                                    : 'bg-white/[0.04] border-white/10 text-[#8E8E9E] hover:text-white' }}"
                                            >
                                                {{ $addon->show_on_liff ? 'แสดงบน LIFF' : 'เฉพาะหลังบ้าน' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <form method="POST" action="{{ route('admin.addons.toggle', $addon) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors {{ $addon->is_active
                                                    ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300 hover:bg-emerald-500/25'
                                                    : 'bg-rose-500/10 border-rose-500/25 text-rose-300 hover:bg-rose-500/20' }}"
                                            >
                                                {{ $addon->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button
                                                type="button"
                                                @click="openEdit(@js($addon), @js(route('admin.addons.update', $addon)))"
                                                class="px-2.5 py-1 rounded-lg bg-white/[0.06] hover:bg-white/[0.12] text-white text-[11px] font-medium transition-colors"
                                            >
                                                แก้ไขราคา
                                            </button>

                                            <form
                                                method="POST"
                                                action="{{ route('admin.addons.destroy', $addon) }}"
                                                onsubmit="return confirmAction(event, 'ลบบริการเสริม &quot;{{ addslashes($addon->name) }}&quot;?', 'ใบจองเดิมที่เคยสั่งไปแล้วจะยังคงยอดเดิมไว้ไม่เปลี่ยนแปลง', 'ยืนยันลบ')"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-300 text-[11px] font-medium transition-colors"
                                                >
                                                    ลบ
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        {{-- Create Add-on Modal --}}
        <div
            x-show="createOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
            @click.self="createOpen = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-white/[0.07] flex items-center justify-between bg-[#16161F]">
                    <h2 class="text-sm font-semibold text-white">เพิ่มบริการเสริมใหม่</h2>
                    <button type="button" @click="createOpen = false" class="p-1 text-[#8E8E9E] hover:text-white">
                        <x-icon name="close" class="w-4 h-4" stroke="1.5" />
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.addons.store') }}" class="p-5 space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1">ชื่อบริการเสริม *</label>
                        <input type="text" name="name" required maxlength="150" placeholder="เช่น เตียงเสริม / อาหารเช้า" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ไอคอนประจำรายการ (โทน Luxury)</label>
                        <input type="hidden" name="icon" :value="createIcon">
                        <div class="grid grid-cols-5 gap-2">
                            @foreach ($iconOptions as $iconKey => $iconLabel)
                                <button
                                    type="button"
                                    @click="createIcon = '{{ $iconKey }}'"
                                    title="{{ $iconLabel }}"
                                    :class="createIcon === '{{ $iconKey }}'
                                        ? 'bg-[#A78BFA]/20 border-[#A78BFA] text-[#DDD6FE]'
                                        : 'bg-[#0E0E13] border-white/[0.08] text-[#9D9DAE] hover:text-white hover:border-white/20'"
                                    class="flex flex-col items-center justify-center gap-1 py-2 px-1 rounded-xl border transition-colors"
                                >
                                    <x-icon :name="$iconKey" class="w-5 h-5" stroke="1.3" />
                                    <span class="text-[9px] truncate max-w-full">{{ \Illuminate\Support\Str::before($iconLabel, ' /') }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1">คำอธิบายสั้น (ไม่บังคับ)</label>
                        <input type="text" name="description" maxlength="255" placeholder="รายละเอียดแสดงใต้ชื่อบริการ" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ราคา (฿) *</label>
                            <input type="number" name="price" step="0.01" min="0" required placeholder="400.00" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">วิธีคิดราคา *</label>
                            <select name="charge_type" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                <option value="per_night">คิดต่อคืน</option>
                                <option value="per_booking">เหมาต่อการจอง</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">จำกัดจำนวนสูงสุด *</label>
                            <input type="number" name="max_quantity" min="1" max="20" value="5" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-[#D4D4DD] cursor-pointer">
                        <input type="checkbox" name="show_on_liff" value="1" checked class="rounded border-white/20 bg-[#0E0E13] text-[#A78BFA] focus:ring-0">
                        <span>แสดงให้ลูกค้าติ๊กเลือกเองบน LINE LIFF</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="createOpen = false" class="px-4 py-2 rounded-xl bg-white/[0.06] text-xs text-white">ยกเลิก</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">บันทึกบริการ</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Add-on Modal --}}
        <div
            x-show="editOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
            @click.self="editOpen = false"
        >
            <div class="w-full max-w-lg rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl overflow-hidden">
                <div class="px-5 py-4 border-b border-white/[0.07] flex items-center justify-between bg-[#16161F]">
                    <h2 class="text-sm font-semibold text-white">แก้ไขบริการเสริม &amp; ราคา</h2>
                    <button type="button" @click="editOpen = false" class="p-1 text-[#8E8E9E] hover:text-white">
                        <x-icon name="close" class="w-4 h-4" stroke="1.5" />
                    </button>
                </div>

                <form method="POST" :action="editForm.action" class="p-5 space-y-4">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1">ชื่อบริการเสริม *</label>
                        <input type="text" name="name" x-model="editForm.name" required maxlength="150" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ไอคอนประจำรายการ (โทน Luxury)</label>
                        <input type="hidden" name="icon" :value="editForm.icon">
                        <div class="grid grid-cols-5 gap-2">
                            @foreach ($iconOptions as $iconKey => $iconLabel)
                                <button
                                    type="button"
                                    @click="editForm.icon = '{{ $iconKey }}'"
                                    title="{{ $iconLabel }}"
                                    :class="editForm.icon === '{{ $iconKey }}'
                                        ? 'bg-[#A78BFA]/20 border-[#A78BFA] text-[#DDD6FE]'
                                        : 'bg-[#0E0E13] border-white/[0.08] text-[#9D9DAE] hover:text-white hover:border-white/20'"
                                    class="flex flex-col items-center justify-center gap-1 py-2 px-1 rounded-xl border transition-colors"
                                >
                                    <x-icon :name="$iconKey" class="w-5 h-5" stroke="1.3" />
                                    <span class="text-[9px] truncate max-w-full">{{ \Illuminate\Support\Str::before($iconLabel, ' /') }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1">คำอธิบายสั้น</label>
                        <input type="text" name="description" x-model="editForm.description" maxlength="255" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ราคา (฿) *</label>
                            <input type="number" name="price" x-model="editForm.price" step="0.01" min="0" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">วิธีคิดราคา *</label>
                            <select name="charge_type" x-model="editForm.charge_type" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                                <option value="per_night">คิดต่อคืน</option>
                                <option value="per_booking">เหมาต่อการจอง</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">จำกัดจำนวนสูงสุด *</label>
                            <input type="number" name="max_quantity" x-model="editForm.max_quantity" min="1" max="20" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.1] text-xs text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-2 text-xs text-[#D4D4DD] cursor-pointer">
                            <input type="checkbox" name="show_on_liff" value="1" x-model="editForm.show_on_liff" class="rounded border-white/20 bg-[#0E0E13] text-[#A78BFA] focus:ring-0">
                            <span>แสดงบน LINE LIFF</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-[#D4D4DD] cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-white/20 bg-[#0E0E13] text-emerald-400 focus:ring-0">
                            <span>เปิดใช้งาน</span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl bg-white/[0.06] text-xs text-white">ยกเลิก</button>
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">บันทึกการแก้ไข</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
