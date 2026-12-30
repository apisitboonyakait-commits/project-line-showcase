@props([
    'tab' => 'rooms',
    'items',
])

{{-- 1. ROOM CREATE / EDIT + LIVE PREVIEW MODAL --}}
@if ($tab === 'rooms')
    <div
        x-show="roomModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
        @click.self="roomModal = false"
    >
        <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
            {{-- Modal Header with Edit / Live Preview Switch --}}
            <div class="px-6 py-4 border-b border-white/[0.07] flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-base font-medium text-white" x-text="roomForm.isEdit ? 'แก้ไขห้องพัก: ' + roomForm.name : 'เพิ่มห้องพักใหม่'"></h2>
                    <p class="text-[11px] text-[#7D7D8E]">จัดการรายละเอียด รูปภาพสูงสุด 5 รูป และสลับดูตัวอย่างการ์ดห้องพักได้ทันที</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                        <button type="button" @click="modalMode = 'edit'" :class="modalMode === 'edit' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3 py-1 rounded-lg text-xs font-medium">แก้ไข</button>
                        <button type="button" @click="modalMode = 'preview'" :class="modalMode === 'preview' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3 py-1 rounded-lg text-xs font-medium">Live Preview</button>
                    </div>
                    <button type="button" @click="roomModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                        <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                    </button>
                </div>
            </div>

            <form method="POST" :action="roomForm.action" enctype="multipart/form-data" @submit.prevent="submitContentModalAjax($event, 'roomModal')" class="flex-1 overflow-y-auto p-6 space-y-5">
                @csrf
                <template x-if="roomForm.isEdit"><input type="hidden" name="_method" value="PUT"></template>

                {{-- Language Switcher Bar (TH / EN) --}}
                <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
                    <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                        <button type="button" @click="langTab = 'th'" :class="langTab === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                            ภาษาไทย (TH)
                        </button>
                        <button type="button" @click="langTab = 'en'" :class="langTab === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                            English (EN)
                        </button>
                    </div>
                    <span class="text-[11px] text-[#7D7D8E]">กรอกแยกได้ทั้ง 2 ภาษาตั้งแต่ตอนเพิ่ม (หากเว้น EN ไว้จะแสดงค่า TH อัตโนมัติ)</span>
                </div>

                {{-- Edit Tab --}}
                <div x-show="modalMode === 'edit'" class="space-y-4">
                    {{-- TH Fields --}}
                    <div x-show="langTab === 'th'" class="space-y-4 p-4 rounded-xl bg-[#0E0E13]/60 border border-white/[0.06]">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">ชื่อห้องพัก (TH) *</label>
                                <input type="text" name="name" x-model="roomForm.name" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">URL Slug (TH) *</label>
                                <input type="text" name="slug" x-model="roomForm.slug" required placeholder="serenity-ocean-suite" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">คำโปรยย่อย (Subtitle TH)</label>
                            <input type="text" name="subtitle" x-model="roomForm.subtitle" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">รายละเอียดห้องพัก (TH)</label>
                            <textarea name="description" x-model="roomForm.description" rows="3" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">ประเภทเตียง (TH) *</label>
                                <input type="text" name="bed_type" x-model="roomForm.bed_type" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">สิ่งอำนวยความสะดวก TH (คั่นด้วย ,)</label>
                                <input type="text" name="amenities_text" x-model="roomForm.amenities_text" placeholder="Wi-Fi ความเร็วสูง, อาหารเช้า, อ่างอาบน้ำ" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>
                    </div>

                    {{-- EN Fields --}}
                    <div x-show="langTab === 'en'" x-cloak class="space-y-4 p-4 rounded-xl bg-[#0E0E13]/60 border border-[#A78BFA]/20">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">Room Name (EN)</label>
                                <input type="text" name="name_en" x-model="roomForm.name_en" placeholder="Serenity Ocean Suite" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">URL Slug (EN)</label>
                                <input type="text" name="slug_en" x-model="roomForm.slug_en" placeholder="serenity-ocean-suite" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">Subtitle (EN)</label>
                            <input type="text" name="subtitle_en" x-model="roomForm.subtitle_en" placeholder="Panoramic ocean view with private terrace" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">Room Description (EN)</label>
                            <textarea name="description_en" x-model="roomForm.description_en" rows="3" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">Bed Type (EN)</label>
                                <input type="text" name="bed_type_en" x-model="roomForm.bed_type_en" placeholder="1 King Bed" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">Amenities EN (comma-separated)</label>
                                <input type="text" name="amenities_en_text" x-model="roomForm.amenities_en_text" placeholder="High-Speed Wi-Fi, Breakfast for 2, Stone Tub" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>
                    </div>

                    {{-- Pricing & Shared Specs --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ราคาต่อคืน (บาท) *</label>
                            <input type="number" step="0.01" min="0" name="price_per_night" x-model="roomForm.price_per_night" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ราคาเต็ม (เฉพาะตอนมีส่วนลด)</label>
                            <input type="number" step="0.01" min="0" name="compare_at_price" x-model="roomForm.compare_at_price" placeholder="เว้นว่างหากไม่มีส่วนลด" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white placeholder-[#5A5A6C] focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ผู้เข้าพักสูงสุด *</label>
                            <input type="number" min="1" max="20" name="max_guests" x-model="roomForm.max_guests" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ขนาด (ตร.ม.)</label>
                            <input type="number" min="1" name="size_sqm" x-model="roomForm.size_sqm" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <input type="hidden" name="sort_order" :value="roomForm.sort_order">
                    <div class="flex flex-wrap items-center gap-6">
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="roomForm.is_active" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                            <span class="text-xs text-[#D4D4DD]">เปิดแสดงบนหน้าเว็บ</span>
                        </label>
                        <label class="inline-flex items-center gap-2 cursor-pointer">
                            <input type="hidden" name="is_featured" value="0">
                            <input type="checkbox" name="is_featured" value="1" x-model="roomForm.is_featured" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                            <span class="text-xs text-[#D4D4DD]">ห้องแนะนำหน้าแรก</span>
                        </label>
                    </div>

                    {{-- Photos Manager (Max 5) --}}
                    <div class="p-4 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-3">
                        <p class="text-xs font-medium text-white">รูปภาพห้องพัก (<span x-text="roomForm.existing_photos.length"></span>/5 รูป)</p>
                        <div class="grid grid-cols-3 sm:grid-cols-5 gap-2.5" x-show="roomForm.existing_photos.length > 0">
                            <template x-for="(photo, idx) in roomForm.existing_photos" :key="photo + idx">
                                <div class="relative rounded-lg overflow-hidden aspect-[4/3] border border-white/10">
                                    <img :src="photo" alt="" class="w-full h-full object-cover">
                                    <input type="hidden" name="existing_photos[]" :value="photo">
                                    <button type="button" @click="roomForm.existing_photos.splice(idx, 1)" class="absolute top-1 right-1 px-1.5 py-0.5 rounded bg-black/75 text-[10px] text-rose-300 hover:bg-rose-600 hover:text-white">ลบ</button>
                                    <span x-show="idx === 0" class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-[#A78BFA] text-[#0B0B0F] text-[9px] font-semibold">ปก</span>
                                </div>
                            </template>
                        </div>
                        <input
                            type="file"
                            name="photos[]"
                            multiple
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            @change="validateImageInput($event, 5)"
                            class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE]"
                        >
                        <p class="text-[11px] text-[#7D7D8E]">รองรับเฉพาะไฟล์ JPG, PNG, WEBP ขนาดไม่เกิน 5MB/รูป (ไม่รับ GIF)</p>
                        <p x-show="uploadError" x-cloak x-text="uploadError" class="text-xs text-rose-400"></p>
                    </div>
                </div>

                {{-- Live Preview Tab (Warm Luxury Room Card + Gallery) --}}
                <div x-show="modalMode === 'preview'" x-cloak class="rounded-2xl bg-[#FAF7F2] text-[#241D18] p-6 space-y-5">
                    <div class="max-w-sm mx-auto rounded-2xl overflow-hidden bg-white border border-[#E4D9CA] shadow-sm">
                        <div class="aspect-[4/3] bg-[#EFE8DD] overflow-hidden">
                            <img :src="roomForm.existing_photos[0] || '/images/rooms/serenity-ocean-suite/SOS1.jpg'" alt="" class="w-full h-full object-cover">
                        </div>
                        <div class="p-5 space-y-2.5">
                            <h3 class="font-display text-2xl text-[#241D18]" x-text="(langTab === 'en' && roomForm.name_en) ? roomForm.name_en : (roomForm.name || 'ชื่อห้องพัก')"></h3>
                            <p class="text-xs text-[#6E6257]" x-text="(langTab === 'en' && roomForm.subtitle_en) ? roomForm.subtitle_en : (roomForm.subtitle || 'คำโปรยย่อยของห้องพัก')"></p>
                            <div class="flex items-center gap-3 text-xs text-[#6E6257] pt-1">
                                <span x-text="langTab === 'en' ? ('Up to ' + (roomForm.max_guests || 2) + ' guests') : ('สูงสุด ' + (roomForm.max_guests || 2) + ' ท่าน')"></span>
                                <span>&middot;</span>
                                <span x-text="(langTab === 'en' && roomForm.bed_type_en) ? roomForm.bed_type_en : (roomForm.bed_type || '1 King Bed')"></span>
                                <template x-if="roomForm.size_sqm">
                                    <span>&middot; <span x-text="roomForm.size_sqm + (langTab === 'en' ? ' sqm' : ' ตร.ม.')"></span></span>
                                </template>
                            </div>
                            <div class="pt-3 border-t border-[#E4D9CA]/70 flex items-baseline justify-between">
                                <div>
                                    <span class="text-lg font-semibold text-[#241D18]" x-text="'฿' + Number(roomForm.price_per_night || 0).toLocaleString()"></span>
                                    <span class="text-xs text-[#6E6257]">/ คืน</span>
                                    <template x-if="roomForm.compare_at_price">
                                        <span class="ml-1.5 text-xs text-[#9C8F82] line-through" x-text="'฿' + Number(roomForm.compare_at_price).toLocaleString()"></span>
                                    </template>
                                </div>
                                <span class="px-3 py-1.5 rounded-lg bg-[#241D18] text-[#FAF7F2] text-xs">ดูรายละเอียด &rarr;</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-white/[0.07] flex items-center justify-end gap-2.5">
                    <button type="button" @click="roomModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">ยกเลิก</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">บันทึกห้องพัก</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- 2. ARTICLE CREATE / EDIT + BLOCK EDITOR + LIVE PREVIEW MODAL --}}
@if ($tab === 'articles')
    <div
        x-show="articleModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
        @click.self="articleModal = false"
    >
        <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
            <div class="px-6 py-4 border-b border-white/[0.07] flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div>
                    <h2 class="text-base font-medium text-white" x-text="articleForm.isEdit ? 'แก้ไขบทความ' : 'เขียนบทความใหม่'"></h2>
                    <p class="text-[11px] text-[#7D7D8E]">Block Editor (หัวข้อย่อย, ย่อหน้า, กรอบคำคม) พร้อมสลับดู Live Preview</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                        <button type="button" @click="modalMode = 'edit'" :class="modalMode === 'edit' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3 py-1 rounded-lg text-xs font-medium">แก้ไข</button>
                        <button type="button" @click="modalMode = 'preview'" :class="modalMode === 'preview' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3 py-1 rounded-lg text-xs font-medium">Live Preview</button>
                    </div>
                    <button type="button" @click="articleModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                        <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                    </button>
                </div>
            </div>

            <form method="POST" :action="articleForm.action" enctype="multipart/form-data" @submit.prevent="submitContentModalAjax($event, 'articleModal')" class="flex-1 overflow-y-auto p-6 space-y-5">
                @csrf
                <template x-if="articleForm.isEdit"><input type="hidden" name="_method" value="PUT"></template>
                <input type="hidden" name="content_blocks" :value="JSON.stringify(articleForm.blocks)">
                <input type="hidden" name="content_blocks_en" :value="JSON.stringify(articleForm.blocks_en)">
                <input type="hidden" name="cover_image_path" :value="articleForm.cover_image_path">

                {{-- Language Switcher Bar (TH / EN) --}}
                <div class="flex flex-wrap items-center justify-between gap-2 pb-1">
                    <div class="inline-flex p-1 rounded-xl bg-[#0E0E13] border border-white/[0.08]">
                        <button type="button" @click="langTab = 'th'" :class="langTab === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                            ภาษาไทย (TH)
                        </button>
                        <button type="button" @click="langTab = 'en'" :class="langTab === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E] hover:text-white'" class="px-3.5 py-1.5 rounded-lg text-xs font-medium transition-colors">
                            English (EN)
                        </button>
                    </div>
                    <span class="text-[11px] text-[#7D7D8E]">เขียนแยกหัวข้อ Slug และเนื้อหาได้ทั้ง 2 ภาษาตั้งแต่ตอนสร้าง</span>
                </div>

                <div x-show="modalMode === 'edit'" class="space-y-4">
                    {{-- TH Content --}}
                    <div x-show="langTab === 'th'" class="space-y-4 p-4 rounded-xl bg-[#0E0E13]/60 border border-white/[0.06]">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">หัวข้อบทความ (TH) *</label>
                                <input type="text" name="title" x-model="articleForm.title" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">URL Slug (TH) *</label>
                                <input type="text" name="slug" x-model="articleForm.slug" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">คำอธิบายย่อย (Excerpt TH)</label>
                            <textarea name="excerpt" x-model="articleForm.excerpt" rows="2" maxlength="320" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                        </div>

                        {{-- TH Block Editor --}}
                        <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-medium text-white">เนื้อหาภาษาไทย (Blocks TH)</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="articleForm.blocks.push({type:'heading', text:''})" class="px-2.5 py-1 rounded-lg bg-[#1A1A25] text-[11px] text-[#DDD6FE]">+ หัวข้อย่อย</button>
                                    <button type="button" @click="articleForm.blocks.push({type:'paragraph', text:''})" class="px-2.5 py-1 rounded-lg bg-[#1A1A25] text-[11px] text-[#DDD6FE]">+ ย่อหน้า</button>
                                    <button type="button" @click="articleForm.blocks.push({type:'quote', text:''})" class="px-2.5 py-1 rounded-lg bg-[#A78BFA]/20 text-[11px] text-[#DDD6FE]">+ กรอบคำคม</button>
                                </div>
                            </div>
                            <template x-for="(blk, bi) in articleForm.blocks" :key="'th-' + bi">
                                <div class="p-3 rounded-lg bg-[#13131A] border border-white/[0.07] space-y-2">
                                    <div class="flex items-center justify-between">
                                        <select x-model="blk.type" class="px-2 py-1 rounded bg-[#0E0E13] border border-white/10 text-[11px] text-[#C4B5FD]">
                                            <option value="paragraph">ย่อหน้า</option>
                                            <option value="heading">หัวข้อย่อย</option>
                                            <option value="quote">กรอบคำคม</option>
                                        </select>
                                        <button type="button" @click="if(articleForm.blocks.length > 1) articleForm.blocks.splice(bi, 1)" class="text-[11px] text-rose-400">ลบ</button>
                                    </div>
                                    <textarea x-model="blk.text" :rows="blk.type === 'heading' ? 1 : 2" class="w-full px-3 py-1.5 rounded-lg bg-[#0E0E13] border border-white/[0.08] text-xs text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- EN Content --}}
                    <div x-show="langTab === 'en'" x-cloak class="space-y-4 p-4 rounded-xl bg-[#0E0E13]/60 border border-[#A78BFA]/20">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">Article Title (EN)</label>
                                <input type="text" name="title_en" x-model="articleForm.title_en" placeholder="The Art of Slow Coastal Living" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1">URL Slug (EN)</label>
                                <input type="text" name="slug_en" x-model="articleForm.slug_en" placeholder="the-art-of-slow-coastal-living" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">Excerpt (EN)</label>
                            <textarea name="excerpt_en" x-model="articleForm.excerpt_en" rows="2" maxlength="320" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                        </div>

                        {{-- EN Block Editor --}}
                        <div class="p-3.5 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-medium text-white">English Content (Blocks EN)</span>
                                <div class="flex flex-wrap gap-1.5">
                                    <button type="button" @click="articleForm.blocks_en.push({type:'heading', text:''})" class="px-2.5 py-1 rounded-lg bg-[#1A1A25] text-[11px] text-[#DDD6FE]">+ Heading</button>
                                    <button type="button" @click="articleForm.blocks_en.push({type:'paragraph', text:''})" class="px-2.5 py-1 rounded-lg bg-[#1A1A25] text-[11px] text-[#DDD6FE]">+ Paragraph</button>
                                    <button type="button" @click="articleForm.blocks_en.push({type:'quote', text:''})" class="px-2.5 py-1 rounded-lg bg-[#A78BFA]/20 text-[11px] text-[#DDD6FE]">+ Quote Box</button>
                                </div>
                            </div>
                            <template x-for="(blk, bi) in articleForm.blocks_en" :key="'en-' + bi">
                                <div class="p-3 rounded-lg bg-[#13131A] border border-white/[0.07] space-y-2">
                                    <div class="flex items-center justify-between">
                                        <select x-model="blk.type" class="px-2 py-1 rounded bg-[#0E0E13] border border-white/10 text-[11px] text-[#C4B5FD]">
                                            <option value="paragraph">Paragraph</option>
                                            <option value="heading">Heading</option>
                                            <option value="quote">Quote Box</option>
                                        </select>
                                        <button type="button" @click="if(articleForm.blocks_en.length > 1) articleForm.blocks_en.splice(bi, 1)" class="text-[11px] text-rose-400">Remove</button>
                                    </div>
                                    <textarea x-model="blk.text" :rows="blk.type === 'heading' ? 1 : 2" class="w-full px-3 py-1.5 rounded-lg bg-[#0E0E13] border border-white/[0.08] text-xs text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Shared Article Metadata --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">หมวดหมู่ *</label>
                            <select name="category" x-model="articleForm.category" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                                @foreach (['Lifestyle', 'Architecture', 'Culinary', 'Wellness'] as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">เวลาอ่าน (นาที)</label>
                            <input type="number" min="1" max="60" name="reading_minutes" x-model="articleForm.reading_minutes" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">วันที่เผยแพร่</label>
                            <input type="date" name="published_at" x-model="articleForm.published_at" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">อัปโหลดภาพปก 1 รูป (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB — ไม่รับ GIF)</label>
                            <input
                                type="file"
                                name="cover_image_file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                @change="if(validateImageInput($event, 1) && $event.target.files[0]) articleForm.coverPreview = URL.createObjectURL($event.target.files[0])"
                                class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE]"
                            >
                            <p x-show="uploadError" x-cloak x-text="uploadError" class="mt-1 text-xs text-rose-400"></p>
                        </div>
                        <div class="flex items-center gap-5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" x-model="articleForm.is_active" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                                <span class="text-xs text-[#D4D4DD]">เผยแพร่</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="hidden" name="is_featured" value="0">
                                <input type="checkbox" name="is_featured" value="1" x-model="articleForm.is_featured" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                                <span class="text-xs text-[#D4D4DD]">บทความเด่น</span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Article Live Preview --}}
                <div x-show="modalMode === 'preview'" x-cloak class="rounded-2xl bg-[#FAF7F2] text-[#241D18] p-6 space-y-5">
                    <div class="rounded-xl overflow-hidden aspect-[16/8] bg-[#E4D9CA]">
                        <img :src="articleForm.coverPreview || '/images/articles/article-lifestyle.jpg'" alt="" class="w-full h-full object-cover">
                    </div>
                    <span class="inline-block px-3 py-1 rounded-full bg-[#EFE8DD] text-xs uppercase tracking-widest text-[#8E633A]" x-text="articleForm.category"></span>
                    <h3 class="font-display text-3xl" x-text="(langTab === 'en' && articleForm.title_en) ? articleForm.title_en : (articleForm.title || 'หัวข้อบทความ')"></h3>
                    <p class="text-sm text-[#6E6257]" x-text="(langTab === 'en' && articleForm.excerpt_en) ? articleForm.excerpt_en : articleForm.excerpt"></p>
                    <hr class="border-[#E4D9CA]">
                    <div class="space-y-3">
                        <template x-for="(blk, bi) in (langTab === 'en' ? articleForm.blocks_en : articleForm.blocks)" :key="'ap-' + langTab + '-' + bi">
                            <div>
                                <h4 x-show="blk.type === 'heading'" class="font-display text-2xl text-[#241D18]" x-text="blk.text"></h4>
                                <p x-show="blk.type === 'paragraph'" class="text-sm leading-relaxed text-[#463B32]" x-text="blk.text"></p>
                                <blockquote x-show="blk.type === 'quote'" class="p-3.5 rounded-xl bg-[#EFE8DD] border-l-4 border-[#8E633A] italic text-sm" x-text="blk.text"></blockquote>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-4 border-t border-white/[0.07] flex items-center justify-end gap-2.5">
                    <button type="button" @click="articleModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">ยกเลิก</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">บันทึกบทความ</button>
                </div>
            </form>
        </div>
    </div>
@endif

{{-- 3. GALLERY CATEGORY CREATE / EDIT + MULTI-UPLOAD MODAL --}}
@if ($tab === 'gallery')
    <div
        x-show="galleryModal"
        x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
        @click.self="galleryModal = false"
    >
        <div class="w-full max-w-4xl max-h-[90vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
            <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between shrink-0">
                <div>
                    <h2 class="text-base font-medium text-white" x-text="galleryForm.isEdit ? 'แก้ไขหมวดหมู่แกลเลอรี: ' + galleryForm.name_th : 'เพิ่มหมวดหมู่และรูปภาพแกลเลอรี'"></h2>
                    <p class="text-[11px] text-[#7D7D8E]">เพิ่มหมวดหมู่พร้อม Multi-upload รูปภาพได้ทันที และจัดการรูปเดิมในหมวดได้ในหน้าเดียว</p>
                </div>
                <button type="button" @click="galleryModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                    <x-icon name="close" class="w-5 h-5" stroke="1.5" />
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-6 space-y-5">
                <form method="POST" :action="galleryForm.action" enctype="multipart/form-data" @submit.prevent="submitContentModalAjax($event, 'galleryModal')" class="space-y-4">
                    @csrf
                    <template x-if="galleryForm.isEdit"><input type="hidden" name="_method" value="PUT"></template>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">ชื่อหมวดหมู่ (TH) *</label>
                            <input type="text" name="name_th" x-model="galleryForm.name_th" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">Category Name (EN) *</label>
                            <input type="text" name="name_en" x-model="galleryForm.name_en" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">Slug *</label>
                            <input type="text" name="slug" x-model="galleryForm.slug" required class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1">คำบรรยายรูปที่อัปโหลดชุดนี้</label>
                            <input type="text" name="image_title" placeholder="เว้นว่างจะใช้ชื่อหมวดหมู่" class="w-full px-3 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-2">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="galleryForm.is_active" class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                            <span class="text-xs text-[#D4D4DD]">เปิดแสดงหมวดหมู่นี้บนหน้าเว็บ</span>
                        </label>
                    </div>

                    <div class="p-4 rounded-xl bg-[#0E0E13] border border-white/[0.07] space-y-2">
                        <label class="block text-xs font-medium text-white">อัปโหลดรูปภาพเข้าหมวดนี้ (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB/รูป — ไม่รับ GIF, สูงสุด 20 รูป)</label>
                        <input
                            type="file"
                            name="images[]"
                            multiple
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                            @change="validateImageInput($event, 20)"
                            class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-1.5 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE]"
                        >
                        <p x-show="uploadError" x-cloak x-text="uploadError" class="text-xs text-rose-400"></p>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-2">
                        <button type="button" @click="galleryModal = false" class="px-4 py-2 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">ยกเลิก</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold">
                            <span x-text="galleryForm.isEdit ? 'บันทึก / อัปโหลดรูปเพิ่ม' : 'สร้างหมวดหมู่และอัปโหลดรูป'"></span>
                        </button>
                    </div>
                </form>

                {{-- Existing Photos Grid (Edit Mode) --}}
                <div x-show="galleryForm.isEdit" class="pt-4 border-t border-white/[0.07] space-y-3">
                    <h3 class="text-xs font-medium text-white">รูปภาพในหมวดหมู่นี้ (<span x-text="galleryForm.images.length"></span> รูป)</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3" x-show="galleryForm.images.length > 0">
                        <template x-for="img in galleryForm.images" :key="img.id">
                            <div class="rounded-xl overflow-hidden bg-[#0E0E13] border border-white/10">
                                <img :src="img.image_url" :alt="img.title" class="w-full aspect-[4/3] object-cover">
                                <div class="p-2 flex items-center justify-between gap-2">
                                    <span class="text-[11px] text-[#BEBECA] truncate" x-text="img.title || 'ไม่มีคำบรรยาย'"></span>
                                    <form method="POST" :action="img.delete_url" @submit.prevent="deleteGalleryImageAjax($event, img.id)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="saving" class="text-[11px] text-rose-400 hover:text-rose-300 shrink-0">ลบ</button>
                                    </form>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif

{{-- 4. 1-CLICK PAGE PREVIEW MODAL (ดูตัวอย่างหน้าตัวเองโดยไม่ต้องกดแก้ไข) --}}
<div
    x-show="previewPageModal"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/80 backdrop-blur-sm"
    @click.self="previewPageModal = false"
>
    <div class="w-full max-w-6xl max-h-[90vh] rounded-2xl bg-[#13131A] border border-white/[0.1] shadow-2xl flex flex-col overflow-hidden">
        <div class="px-6 py-4 border-b border-white/[0.07] flex items-center justify-between shrink-0">
            <div>
                <h2 class="text-base font-medium text-white">
                    @if ($tab === 'rooms') ตัวอย่างการ์ดห้องพักบนหน้าเว็บ @elseif ($tab === 'articles') ตัวอย่างการ์ดบทความบนหน้าเว็บ @else ตัวอย่างหน้าแกลเลอรีทั้งหมด @endif
                </h2>
                <p class="text-[11px] text-[#7D7D8E]">แสดงตัวอย่างตามข้อมูลจริงในฐานข้อมูลปัจจุบัน</p>
            </div>
            <button type="button" @click="previewPageModal = false" class="p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06]">
                <x-icon name="close" class="w-5 h-5" stroke="1.5" />
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-6 bg-[#FAF7F2] text-[#241D18]">
            @if ($tab === 'rooms')
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @forelse ($items as $room)
                        <div class="rounded-2xl overflow-hidden bg-white border border-[#E4D9CA] shadow-sm flex flex-col">
                            <div class="aspect-[4/3] bg-[#EFE8DD] overflow-hidden relative">
                                <img src="{{ $room->image_url ?: '/images/rooms/serenity-ocean-suite/SOS1.jpg' }}" alt="{{ $room->name }}" class="w-full h-full object-cover">
                                <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full bg-[#241D18]/80 text-[#FAF7F2] text-[10px]">
                                    {{ count($room->galleryPhotos()) }} รูป
                                </span>
                            </div>
                            <div class="p-5 flex-1 flex flex-col justify-between space-y-3">
                                <div>
                                    <h3 class="font-display text-2xl text-[#241D18]">{{ $room->name }}</h3>
                                    <p class="text-xs text-[#6E6257] mt-1">{{ $room->subtitle }}</p>
                                </div>
                                <div class="pt-3 border-t border-[#E4D9CA]/70 flex items-baseline justify-between">
                                    <div>
                                        <span class="text-lg font-semibold text-[#241D18]">฿{{ number_format((float) $room->price_per_night) }}</span>
                                        <span class="text-xs text-[#6E6257]">/ คืน</span>
                                        @if ($room->compare_at_price)
                                            <span class="ml-1 text-xs text-[#9C8F82] line-through">฿{{ number_format((float) $room->compare_at_price) }}</span>
                                        @endif
                                    </div>
                                    <span class="text-xs text-[#8E633A]">สูงสุด {{ $room->max_guests }} ท่าน</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="col-span-full text-center text-sm text-[#6E6257] py-10">ยังไม่มีห้องพักสำหรับแสดงตัวอย่าง</p>
                    @endforelse
                </div>
            @elseif ($tab === 'articles')
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @forelse ($items as $article)
                        <div class="rounded-2xl overflow-hidden bg-white border border-[#E4D9CA] shadow-sm">
                            <div class="aspect-[16/10] bg-[#EFE8DD] overflow-hidden">
                                <img src="{{ $article->cover_image ?: '/images/articles/article-lifestyle.jpg' }}" alt="{{ $article->title }}" class="w-full h-full object-cover">
                            </div>
                            <div class="p-5 space-y-2">
                                <span class="text-[10px] uppercase tracking-widest text-[#8E633A]">{{ $article->category }} &middot; อ่าน {{ $article->reading_minutes }} นาที</span>
                                <h3 class="font-display text-xl text-[#241D18] leading-snug">{{ $article->title }}</h3>
                                <p class="text-xs text-[#6E6257] line-clamp-2">{{ $article->excerpt }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="col-span-full text-center text-sm text-[#6E6257] py-10">ยังไม่มีบทความสำหรับแสดงตัวอย่าง</p>
                    @endforelse
                </div>
            @else
                <div x-data="{ activeCat: 'all' }" class="space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="activeCat = 'all'" :class="activeCat === 'all' ? 'bg-[#241D18] text-[#FAF7F2]' : 'bg-white text-[#6E6257] border border-[#E4D9CA]'" class="px-3.5 py-1.5 rounded-full text-xs font-medium">ทั้งหมด</button>
                        @foreach ($items as $cat)
                            <button type="button" @click="activeCat = '{{ $cat->slug }}'" :class="activeCat === '{{ $cat->slug }}' ? 'bg-[#241D18] text-[#FAF7F2]' : 'bg-white text-[#6E6257] border border-[#E4D9CA]'" class="px-3.5 py-1.5 rounded-full text-xs font-medium">
                                {{ $cat->name_th }} ({{ $cat->images_count }})
                            </button>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3">
                        @foreach ($items as $cat)
                            @foreach ($cat->images as $img)
                                <div x-show="activeCat === 'all' || activeCat === '{{ $cat->slug }}'" class="rounded-xl overflow-hidden bg-white border border-[#E4D9CA] shadow-sm">
                                    <img src="{{ $img->image_url }}" alt="{{ $img->title }}" class="w-full aspect-[4/3] object-cover">
                                    <div class="p-2.5">
                                        <p class="text-xs font-medium text-[#241D18] truncate">{{ $img->title ?: $cat->name_th }}</p>
                                        <p class="text-[10px] text-[#8E633A]">{{ $cat->name_th }}</p>
                                    </div>
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
