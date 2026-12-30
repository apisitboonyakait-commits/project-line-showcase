@extends('layouts.admin', ['activeNav' => 'settings_general', 'pageTitle' => 'SEO & ข้อมูลติดต่อ'])

@section('title', 'SEO & ข้อมูลติดต่อ')

@section('content')
    @php
        $val = fn (string $key, string $lang = 'th') => old("{$key}_{$lang}", $settingsMap[$key]["value_{$lang}"] ?? '');
    @endphp

    <div class="max-w-4xl space-y-6">
        <div>
            <h1 class="text-2xl font-medium text-[#F4F4F6] tracking-tight">ตั้งค่า SEO &amp; ช่องทางติดต่อโรงแรม</h1>
            <p class="text-sm text-[#8E8E9E] mt-1">
                แก้ไขชื่อโรงแรม ค่า Meta SEO (ซิงก์ไปยังรายงาน SEO อัตโนมัติ) และช่องทางติดต่อ LINE OA
            </p>
        </div>

        @if (session('status'))
            <div class="px-4 py-3 rounded-xl bg-emerald-500/15 border border-emerald-500/30 text-xs sm:text-sm text-emerald-300">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs sm:text-sm text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.settings.general.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Brand & SEO --}}
            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <h2 class="text-base font-medium text-white border-b border-white/[0.06] pb-3">ข้อมูลแบรนด์ &amp; Meta SEO หน้าแรก</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ชื่อโรงแรม (ภาษาไทย)</label>
                        <input type="text" name="hotel_name_th" value="{{ $val('hotel_name', 'th') }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Hotel Name (English)</label>
                        <input type="text" name="hotel_name_en" value="{{ $val('hotel_name', 'en') }}" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Meta Title (TH — แนะนำ 30–60 ตัว)</label>
                        <input type="text" name="seo_meta_title_th" value="{{ $val('seo_meta_title', 'th') }}" required maxlength="160" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Meta Title (EN)</label>
                        <input type="text" name="seo_meta_title_en" value="{{ $val('seo_meta_title', 'en') }}" maxlength="160" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Meta Description (TH — แนะนำ 70–160 ตัว)</label>
                        <textarea name="seo_meta_description_th" rows="3" required maxlength="320" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">{{ $val('seo_meta_description', 'th') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Meta Description (EN)</label>
                        <textarea name="seo_meta_description_en" rows="3" maxlength="320" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">{{ $val('seo_meta_description', 'en') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Contact & LINE OA --}}
            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <h2 class="text-base font-medium text-white border-b border-white/[0.06] pb-3">ข้อมูลติดต่อ &amp; LINE OA</h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">เบอร์โทรติดต่อ</label>
                        <input type="text" name="contact_phone" value="{{ old('contact_phone', $settingsMap['contact_phone']['value_th'] ?? '') }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">อีเมลติดต่อ</label>
                        <input type="email" name="contact_email" value="{{ old('contact_email', $settingsMap['contact_email']['value_th'] ?? '') }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ลิงก์ LINE OA</label>
                        <input type="text" name="line_oa_url" value="{{ old('line_oa_url', $settingsMap['line_oa_url']['value_th'] ?? '') }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">ที่อยู่โรงแรม (TH)</label>
                        <textarea name="contact_address_th" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">{{ $val('contact_address', 'th') }}</textarea>
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Hotel Address (EN)</label>
                        <textarea name="contact_address_en" rows="2" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">{{ $val('contact_address', 'en') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Social Media Links --}}
            <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                <div>
                    <h2 class="text-base font-medium text-white border-b border-white/[0.06] pb-3">ลิงก์โซเชียลมีเดีย (แสดงที่ Footer หน้าเว็บ)</h2>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Instagram URL</label>
                        <input type="url" name="social_instagram" value="{{ old('social_instagram', $settingsMap['social_instagram']['value_th'] ?? '') }}" placeholder="https://instagram.com/..." class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">Facebook URL</label>
                        <input type="url" name="social_facebook" value="{{ old('social_facebook', $settingsMap['social_facebook']['value_th'] ?? '') }}" placeholder="https://facebook.com/..." class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-xs text-[#C8C8D4] mb-1.5">YouTube URL</label>
                        <input type="url" name="social_youtube" value="{{ old('social_youtube', $settingsMap['social_youtube']['value_th'] ?? '') }}" placeholder="https://youtube.com/@..." class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                    </div>
                </div>
                <p class="text-[11px] text-[#7D7D8E]">เว้นว่างหากไม่ต้องการแสดงไอคอนช่องทางนั้นบน Footer</p>
            </div>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-sm font-semibold transition-colors">
                    บันทึกการตั้งค่า
                </button>
            </div>
        </form>
    </div>
@endsection
