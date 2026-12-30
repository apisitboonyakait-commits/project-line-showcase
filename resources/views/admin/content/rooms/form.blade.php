@extends('layouts.admin', ['activeNav' => 'content_rooms', 'pageTitle' => $room->exists ? 'แก้ไขห้องพัก' : 'เพิ่มห้องพัก'])

@section('title', $room->exists ? 'แก้ไขห้องพัก' : 'เพิ่มห้องพัก')

@section('content')
    @php
        $photos = old('existing_photos', $room->galleryPhotos());
        $amenitiesText = old('amenities_text', is_array($room->amenities) ? implode(', ', $room->amenities) : '');
        $amenitiesEnText = old('amenities_en_text', is_array($room->amenities_en) ? implode(', ', $room->amenities_en) : '');
    @endphp

    <div
        class="max-w-4xl space-y-6"
        x-data="{
            langTab: 'th',
            existingPhotos: {{ Js::from(array_values($photos)) }},
            removeExisting(idx) {
                this.existingPhotos.splice(idx, 1);
            }
        }"
    >
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-medium text-[#F4F4F6]">{{ $room->exists ? 'แก้ไขห้องพัก: '.$room->name : 'เพิ่มห้องพักใหม่' }}</h1>
                <p class="text-xs text-[#8E8E9E] mt-1">ใส่รูปภาพห้องพักได้สูงสุด 5 รูป ตั้งค่าได้ทั้ง TH/EN และราคาส่วนลด</p>
            </div>
            <a href="{{ route('admin.content.index', ['tab' => 'rooms']) }}" class="px-3.5 py-2 rounded-xl bg-[#15151C] border border-white/[0.08] text-xs text-[#D4D4DD] hover:text-white">
                &larr; กลับไปหน้ารายการ
            </a>
        </div>

        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ $room->exists ? route('admin.rooms.update', $room) : route('admin.rooms.store') }}"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($room->exists) @method('PUT') @endif

            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                    <button type="button" @click="langTab = 'th'" :class="langTab === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs font-medium">ภาษาไทย (TH)</button>
                    <button type="button" @click="langTab = 'en'" :class="langTab === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs font-medium">English (EN)</button>
                </div>

                <div x-show="langTab === 'th'" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">ชื่อห้องพัก (TH) *</label>
                            <input type="text" name="name" value="{{ old('name', $room->name) }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">URL Slug (TH) *</label>
                            <input type="text" name="slug" value="{{ old('slug', $room->slug) }}" required placeholder="serenity-ocean-suite" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">คำโปรยย่อย (Subtitle TH)</label>
                        <input type="text" name="subtitle" value="{{ old('subtitle', $room->subtitle) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">รายละเอียดห้องพัก (TH)</label>
                        <textarea name="description" rows="4" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">{{ old('description', $room->description) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">ประเภทเตียง (TH) *</label>
                            <input type="text" name="bed_type" value="{{ old('bed_type', $room->bed_type) }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">สิ่งอำนวยความสะดวก TH (คั่นด้วย ,)</label>
                            <input type="text" name="amenities_text" value="{{ $amenitiesText }}" placeholder="Wi-Fi ความเร็วสูง, อาหารเช้า, ระเบียงส่วนตัว" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>
                </div>

                <div x-show="langTab === 'en'" x-cloak class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">Room Name (EN)</label>
                            <input type="text" name="name_en" value="{{ old('name_en', $room->name_en) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">URL Slug (EN)</label>
                            <input type="text" name="slug_en" value="{{ old('slug_en', $room->slug_en) }}" placeholder="serenity-ocean-suite" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Subtitle (EN)</label>
                        <input type="text" name="subtitle_en" value="{{ old('subtitle_en', $room->subtitle_en) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Room Description (EN)</label>
                        <textarea name="description_en" rows="4" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">{{ old('description_en', $room->description_en) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">Bed Type (EN)</label>
                            <input type="text" name="bed_type_en" value="{{ old('bed_type_en', $room->bed_type_en) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">Amenities EN (comma-separated)</label>
                            <input type="text" name="amenities_en_text" value="{{ $amenitiesEnText }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 pt-2 border-t border-white/[0.06]">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ราคาต่อคืน (บาท) *</label>
                        <input type="number" step="0.01" min="0" name="price_per_night" value="{{ old('price_per_night', $room->price_per_night) }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ราคาเต็ม (เฉพาะตอนมีส่วนลด)</label>
                        <input type="number" step="0.01" min="0" name="compare_at_price" value="{{ old('compare_at_price', $room->compare_at_price) }}" placeholder="เว้นว่างหากไม่มีส่วนลด" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white placeholder-[#5A5A6C] focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ผู้เข้าพักสูงสุด *</label>
                        <input type="number" min="1" max="20" name="max_guests" value="{{ old('max_guests', $room->max_guests) }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ขนาดห้อง (ตร.ม.)</label>
                        <input type="number" min="1" name="size_sqm" value="{{ old('size_sqm', $room->size_sqm) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                </div>

                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1.5">ลำดับการแสดง</label>
                    <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $room->sort_order ?? 0) }}" class="w-40 px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                </div>

                <div class="flex flex-wrap items-center gap-6 pt-2">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $room->is_active)) class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                        <span class="text-xs text-[#D4D4DD]">เปิดแสดงบนหน้าเว็บ</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="hidden" name="is_featured" value="0">
                        <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $room->is_featured)) class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                        <span class="text-xs text-[#D4D4DD]">แสดงเป็นห้องแนะนำหน้าแรก</span>
                    </label>
                </div>
            </div>

            {{-- Gallery 5 Photos --}}
            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-medium text-white">รูปภาพห้องพัก (สูงสุด 5 รูป — รูปแรกจะเป็นรูปปก)</h2>
                        <p class="text-xs text-[#7D7D8E]">มีรูปเดิมอยู่ <span x-text="existingPhotos.length"></span>/5 รูป</p>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3" x-show="existingPhotos.length > 0">
                    <template x-for="(photo, index) in existingPhotos" :key="photo + index">
                        <div class="relative group rounded-xl overflow-hidden bg-[#0E0E13] border border-white/10 aspect-[4/3]">
                            <img :src="photo" alt="" class="w-full h-full object-cover">
                            <input type="hidden" name="existing_photos[]" :value="photo">
                            <button
                                type="button"
                                @click="removeExisting(index)"
                                class="absolute top-1.5 right-1.5 px-2 py-0.5 rounded-md bg-black/75 text-[10px] text-rose-300 hover:bg-rose-600 hover:text-white"
                            >ลบ</button>
                            <span x-show="index === 0" class="absolute bottom-1.5 left-1.5 px-1.5 py-0.5 rounded bg-[#A78BFA] text-[#0B0B0F] text-[10px] font-semibold">ปก</span>
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs text-[#C8C8D4] mb-1.5">อัปโหลดรูปเพิ่ม (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB/รูป ไม่รับ GIF — รวมไม่เกิน 5 รูป)</label>
                    <input type="file" name="photos[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE] hover:file:bg-[#A78BFA]/30">
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('admin.content.index', ['tab' => 'rooms']) }}" class="px-4 py-2.5 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">ยกเลิก</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors">
                    บันทึกข้อมูลห้องพัก
                </button>
            </div>
        </form>

        @if ($room->exists)
            @php $roomUnits = $room->units()->orderBy('room_number')->get(); @endphp
            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <div>
                    <h2 class="text-sm font-medium text-white">เลขห้องจริงในประเภทนี้ ({{ $roomUnits->count() }} ห้อง)</h2>
                    <p class="text-xs text-[#7D7D8E] mt-0.5">ใช้แยกห้องบนปฏิทินการจอง เช่น 001, 002, 003, 004 และสลับสถานะปิดซ่อมเฉพาะห้องได้</p>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    @forelse ($roomUnits as $u)
                        <div class="inline-flex items-center gap-2.5 pl-3.5 pr-2 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] hover:border-white/20 transition-colors text-xs">
                            <span class="font-semibold text-white">ห้อง {{ $u->room_number }}</span>
                            <form method="POST" action="{{ route('admin.room-units.toggle', $u) }}">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    title="คลิกเพื่อสลับสถานะ"
                                    class="group/status cursor-pointer inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[11px] font-medium transition-all {{ $u->status === 1
                                        ? 'bg-emerald-500/15 border-emerald-500/35 text-emerald-300 hover:bg-amber-500/20 hover:border-amber-400/60 hover:text-amber-200'
                                        : 'bg-rose-500/15 border-rose-500/35 text-rose-300 hover:bg-emerald-500/20 hover:border-emerald-400/60 hover:text-emerald-200' }}"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $u->status === 1 ? 'bg-emerald-400 group-hover/status:bg-amber-300' : 'bg-rose-400 group-hover/status:bg-emerald-300' }}"></span>
                                    <span class="group-hover/status:hidden">{{ $u->status === 1 ? 'พร้อมใช้' : 'ปิดซ่อม' }}</span>
                                    <span class="hidden group-hover/status:inline">{{ $u->status === 1 ? 'เปลี่ยนเป็นปิดซ่อม' : 'เปลี่ยนเป็นพร้อมใช้' }}</span>
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.room-units.destroy', $u) }}" onsubmit="return confirmAction(event, 'ยืนยันเอาเลขห้อง {{ $u->room_number }} ออก?', 'หากมีประวัติการจองผูกอยู่ ระบบจะป้องกันการลบให้', 'เอาออก')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" title="เอาเลขห้องออก" class="w-6 h-6 rounded-lg bg-white/[0.04] border border-white/[0.07] text-[#8E8E9E] hover:bg-rose-500/20 hover:border-rose-500/45 hover:text-rose-300 inline-flex items-center justify-center transition-all">
                                    <x-icon name="close" class="w-3.5 h-3.5" stroke="1.8" />
                                </button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-[#7D7D8E]">ยังไม่มีเลขห้องในประเภทนี้</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('admin.room-units.store') }}" class="flex flex-wrap items-end gap-3 pt-2 border-t border-white/[0.06]">
                    @csrf
                    <input type="hidden" name="room_id" value="{{ $room->id }}">
                    <div>
                        <label class="block text-[11px] text-[#C8C8D4] mb-1">เลขห้องใหม่ *</label>
                        <input type="text" name="room_number" required placeholder="เช่น 005" class="w-36 px-3 py-1.5 rounded-lg bg-[#0E0E13] border border-white/[0.09] text-xs text-white">
                    </div>
                    <div>
                        <label class="block text-[11px] text-[#C8C8D4] mb-1">ชั้น</label>
                        <input type="text" name="floor" placeholder="1" class="w-24 px-3 py-1.5 rounded-lg bg-[#0E0E13] border border-white/[0.09] text-xs text-white">
                    </div>
                    <button type="submit" class="px-4 py-1.5 rounded-lg bg-[#A78BFA]/20 border border-[#A78BFA]/35 text-xs font-medium text-[#DDD6FE] hover:bg-[#A78BFA]/30">
                        + เพิ่มเลขห้อง
                    </button>
                </form>
            </div>
        @endif
    </div>
@endsection
