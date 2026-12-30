@extends('layouts.admin', ['activeNav' => 'content_gallery', 'pageTitle' => $category->exists ? 'แก้ไขหมวดหมู่แกลเลอรี' : 'เพิ่มหมวดหมู่แกลเลอรี'])

@section('title', $category->exists ? 'แก้ไขหมวดหมู่แกลเลอรี' : 'เพิ่มหมวดหมู่แกลเลอรี')

@section('content')
    <div class="max-w-5xl space-y-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-medium text-[#F4F4F6]">
                    {{ $category->exists ? 'หมวดหมู่แกลเลอรี: '.$category->name_th : 'เพิ่มหมวดหมู่และรูปภาพแกลเลอรี' }}
                </h1>
                <p class="text-xs text-[#8E8E9E] mt-1">
                    อัปโหลดหลายรูปภาพเข้าไปพร้อมกันได้ทั้งตอนสร้างหมวดหมู่ใหม่และตอนแก้ไข
                </p>
            </div>
            <a href="{{ route('admin.content.index', ['tab' => 'gallery']) }}" class="px-3.5 py-2 rounded-xl bg-[#15151C] border border-white/[0.08] text-xs text-[#D4D4DD] hover:text-white">
                &larr; กลับไปรายการแกลเลอรี
            </a>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ $category->exists ? route('admin.gallery.update', $category) : route('admin.gallery.store') }}"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($category->exists) @method('PUT') @endif

            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ชื่อหมวดหมู่ (ภาษาไทย) *</label>
                        <input type="text" name="name_th" value="{{ old('name_th', $category->name_th) }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Category Name (EN) *</label>
                        <input type="text" name="name_en" value="{{ old('name_en', $category->name_en) }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Slug *</label>
                        <input type="text" name="slug" value="{{ old('slug', $category->slug) }}" required placeholder="resort-atmosphere" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ลำดับการแสดง</label>
                        <input type="number" min="0" name="sort_order" value="{{ old('sort_order', $category->sort_order ?? 0) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <label class="inline-flex items-center gap-2 cursor-pointer pb-2">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                        <span class="text-xs text-[#D4D4DD]">เปิดแสดงหมวดหมู่นี้บนหน้าเว็บ</span>
                    </label>
                </div>

                <div class="pt-3 border-t border-white/[0.06] space-y-3">
                    <h2 class="text-sm font-medium text-white">อัปโหลดรูปภาพเข้าหมวดหมู่นี้ (Multi-Upload)</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">คำบรรยายรูปชุดนี้ (ถ้าไม่ระบุจะใช้ชื่อหมวดหมู่)</label>
                            <input type="text" name="image_title" placeholder="เช่น บรรยากาศริมทะเล Aurelia Cove" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">เลือกไฟล์รูปภาพ (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB/รูป ไม่รับ GIF — สูงสุด 20 รูป)</label>
                            <input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE] hover:file:bg-[#A78BFA]/30">
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('admin.content.index', ['tab' => 'gallery']) }}" class="px-4 py-2.5 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">ยกเลิก</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors">
                    {{ $category->exists ? 'บันทึกการแก้ไข / อัปโหลดรูปเพิ่ม' : 'สร้างหมวดหมู่และอัปโหลดรูป' }}
                </button>
            </div>
        </form>

        {{-- Existing Photos Grid (Edit Mode) --}}
        @if ($category->exists)
            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <h2 class="text-sm font-medium text-white">รูปภาพในหมวดหมู่นี้ ({{ $category->images->count() }} รูป)</h2>

                @if ($category->images->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-5 gap-3">
                        @foreach ($category->images as $img)
                            <div class="relative group rounded-xl overflow-hidden bg-[#0E0E13] border border-white/10">
                                <img src="{{ $img->image_url }}" alt="{{ $img->title }}" class="w-full aspect-[4/3] object-cover">
                                <div class="p-2 flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-[#BEBECA] truncate">{{ $img->title ?: 'ไม่มีคำบรรยาย' }}</span>
                                    <form method="POST" action="{{ route('admin.gallery.images.destroy', $img) }}" onsubmit="return confirmAction(event, 'ลบรูปนี้ออกจากหมวดหมู่?', 'รูปภาพจะถูกนำออกจากแกลเลอรี', 'ลบรูปภาพ')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-[11px] text-rose-400 hover:text-rose-300 shrink-0">ลบ</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#7D7D8E]">ยังไม่มีรูปภาพในหมวดหมู่นี้ — สามารถเลือกไฟล์และกดบันทึกด้านบนเพื่ออัปโหลดได้ทันที</p>
                @endif
            </div>
        @endif
    </div>
@endsection
