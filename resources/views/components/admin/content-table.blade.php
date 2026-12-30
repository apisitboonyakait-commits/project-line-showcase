@props([
    'tab' => 'rooms',
    'items',
])

<div class="rounded-2xl bg-[#13131A] border border-white/[0.07] overflow-hidden">
    <div class="overflow-x-auto">
        @if ($tab === 'rooms')
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/[0.07] bg-[#16161F] text-[11px] uppercase tracking-wider text-[#8E8E9E]">
                        <th class="py-3.5 px-4 font-medium">ห้องพัก</th>
                        <th class="py-3.5 px-4 font-medium">ราคา / คืน</th>
                        <th class="py-3.5 px-4 font-medium">ความจุ &amp; รูป</th>
                        <th class="py-3.5 px-4 font-medium">สถานะ</th>
                        <th class="py-3.5 px-4 font-medium text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06] text-sm">
                    @forelse ($items as $room)
                        @php
                            $photos = $room->galleryPhotos();
                            $roomPayload = [
                                'id' => $room->id,
                                'action' => route('admin.rooms.update', $room),
                                'name' => $room->name,
                                'name_en' => $room->name_en ?? '',
                                'slug' => $room->slug,
                                'slug_en' => $room->slug_en ?? '',
                                'subtitle' => $room->subtitle ?? '',
                                'subtitle_en' => $room->subtitle_en ?? '',
                                'description' => $room->description ?? '',
                                'description_en' => $room->description_en ?? '',
                                'price_per_night' => (string) $room->price_per_night,
                                'compare_at_price' => $room->compare_at_price ? (string) $room->compare_at_price : '',
                                'max_guests' => (int) $room->max_guests,
                                'bed_type' => $room->bed_type ?? '1 King Bed',
                                'bed_type_en' => $room->bed_type_en ?? '',
                                'size_sqm' => $room->size_sqm ? (string) $room->size_sqm : '',
                                'amenities_text' => is_array($room->amenities) ? implode(', ', $room->amenities) : '',
                                'amenities_en_text' => is_array($room->amenities_en) ? implode(', ', $room->amenities_en) : '',
                                'existing_photos' => $photos,
                                'is_active' => (bool) $room->is_active,
                                'is_featured' => (bool) $room->is_featured,
                                'sort_order' => (int) ($room->sort_order ?? 0),
                            ];
                        @endphp
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <img
                                        src="{{ $room->image_url ?: '/images/rooms/serenity-ocean-suite/SOS1.jpg' }}"
                                        alt="{{ $room->name }}"
                                        class="w-12 h-9 rounded-lg object-cover border border-white/10 shrink-0"
                                    >
                                    <div class="min-w-0">
                                        <p class="font-medium text-white truncate">{{ $room->name }}</p>
                                        <p class="text-xs font-mono text-[#A78BFA] truncate">/rooms/{{ $room->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="font-semibold text-white">฿{{ number_format((float) $room->price_per_night) }}</span>
                                @if ($room->compare_at_price)
                                    <span class="ml-1.5 text-xs text-[#7D7D8E] line-through">฿{{ number_format((float) $room->compare_at_price) }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#C8C8D4]">
                                {{ $room->max_guests }} ท่าน &middot; {{ count($photos) }}/5 รูป
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <div class="flex items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md border text-[11px] {{ $room->is_active ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-white/5 text-[#8E8E9E] border-white/10' }}">
                                        {{ $room->is_active ? 'เปิดแสดง' : 'ซ่อน' }}
                                    </span>
                                    @if ($room->is_featured)
                                        <span class="px-2 py-0.5 rounded-md bg-[#A78BFA]/15 border border-[#A78BFA]/30 text-[11px] text-[#DDD6FE]">แนะนำ</span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click='openRoomModal(@json($roomPayload))'
                                        class="px-3 py-1.5 rounded-lg bg-[#1A1A25] border border-white/[0.09] text-xs font-medium text-[#E4E4EC] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                                    >
                                        แก้ไข
                                    </button>
                                    <form method="POST" action="{{ route('admin.rooms.destroy', $room) }}" @submit.prevent="deleteContentAjax($event, 'ยืนยันลบห้องพักนี้?', 'ข้อมูลห้องพักและรูปภาพที่ผูกอยู่จะถูกลบออก', 'ลบห้องพัก')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="saving" class="px-3 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/25 text-xs text-rose-300 hover:bg-rose-500/20 disabled:opacity-50 transition-colors">
                                            ลบ
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-sm text-[#7D7D8E]">ยังไม่มีข้อมูลห้องพัก</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @elseif ($tab === 'articles')
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/[0.07] bg-[#16161F] text-[11px] uppercase tracking-wider text-[#8E8E9E]">
                        <th class="py-3.5 px-4 font-medium">บทความ</th>
                        <th class="py-3.5 px-4 font-medium">หมวดหมู่</th>
                        <th class="py-3.5 px-4 font-medium">เวลาอ่าน</th>
                        <th class="py-3.5 px-4 font-medium">สถานะ</th>
                        <th class="py-3.5 px-4 font-medium text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06] text-sm">
                    @forelse ($items as $article)
                        @php
                            $articlePayload = [
                                'id' => $article->id,
                                'action' => route('admin.articles.update', $article),
                                'title' => $article->title,
                                'title_en' => $article->title_en ?? '',
                                'slug' => $article->slug,
                                'slug_en' => $article->slug_en ?? '',
                                'category' => $article->category ?? 'Lifestyle',
                                'excerpt' => $article->excerpt ?? '',
                                'excerpt_en' => $article->excerpt_en ?? '',
                                'cover_image_path' => $article->cover_image ?? '',
                                'reading_minutes' => (int) ($article->reading_minutes ?? 4),
                                'published_at' => $article->published_at?->format('Y-m-d') ?? now()->toDateString(),
                                'is_active' => (bool) $article->is_active,
                                'is_featured' => (bool) $article->is_featured,
                                'blocks' => is_array($article->content) && count($article->content) ? $article->content : [['type' => 'paragraph', 'text' => '']],
                                'blocks_en' => is_array($article->content_en) && count($article->content_en) ? $article->content_en : [['type' => 'paragraph', 'text' => '']],
                            ];
                        @endphp
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <img
                                        src="{{ $article->cover_image ?: '/images/articles/article-lifestyle.jpg' }}"
                                        alt="{{ $article->title }}"
                                        class="w-12 h-9 rounded-lg object-cover border border-white/10 shrink-0"
                                    >
                                    <div class="min-w-0 max-w-md">
                                        <p class="font-medium text-white truncate">{{ $article->title }}</p>
                                        <p class="text-xs font-mono text-[#A78BFA] truncate">/articles/{{ $article->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg bg-[#1B1B26] border border-white/[0.07] text-xs text-[#C8C8D4]">
                                    {{ $article->category }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#C8C8D4]">
                                {{ $article->reading_minutes }} นาที
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md border text-[11px] {{ $article->is_active ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-white/5 text-[#8E8E9E] border-white/10' }}">
                                    {{ $article->is_active ? 'เผยแพร่' : 'ซ่อน' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click='openArticleModal(@json($articlePayload))'
                                        class="px-3 py-1.5 rounded-lg bg-[#1A1A25] border border-white/[0.09] text-xs font-medium text-[#E4E4EC] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                                    >
                                        แก้ไข
                                    </button>
                                    <form method="POST" action="{{ route('admin.articles.destroy', $article) }}" @submit.prevent="deleteContentAjax($event, 'ยืนยันลบบทความนี้?', 'บทความจะถูกลบออกจากระบบถาวร', 'ลบบทความ')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="saving" class="px-3 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/25 text-xs text-rose-300 hover:bg-rose-500/20 disabled:opacity-50 transition-colors">
                                            ลบ
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-sm text-[#7D7D8E]">ยังไม่มีบทความ</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @else
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-white/[0.07] bg-[#16161F] text-[11px] uppercase tracking-wider text-[#8E8E9E]">
                        <th class="py-3.5 px-4 font-medium">หมวดหมู่แกลเลอรี</th>
                        <th class="py-3.5 px-4 font-medium">ตัวอย่างภาพ</th>
                        <th class="py-3.5 px-4 font-medium">จำนวนรูป</th>
                        <th class="py-3.5 px-4 font-medium">สถานะ</th>
                        <th class="py-3.5 px-4 font-medium text-right">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/[0.06] text-sm">
                    @forelse ($items as $cat)
                        @php
                            $galleryPayload = [
                                'id' => $cat->id,
                                'action' => route('admin.gallery.update', $cat),
                                'name_th' => $cat->name_th,
                                'name_en' => $cat->name_en,
                                'slug' => $cat->slug,
                                'is_active' => (bool) $cat->is_active,
                                'sort_order' => (int) ($cat->sort_order ?? 0),
                                'images' => $cat->images->map(fn ($img) => [
                                    'id' => $img->id,
                                    'title' => $img->title ?? '',
                                    'image_url' => $img->image_url,
                                    'delete_url' => route('admin.gallery.images.destroy', $img),
                                ])->values()->all(),
                            ];
                        @endphp
                        <tr class="hover:bg-white/[0.02] transition-colors">
                            <td class="py-3.5 px-4">
                                <p class="font-medium text-white">{{ $cat->name_th }}</p>
                                <p class="text-xs text-[#8E8E9E]">{{ $cat->name_en }} &middot; <span class="font-mono text-[#A78BFA]">{{ $cat->slug }}</span></p>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center -space-x-2">
                                    @forelse ($cat->images->take(4) as $thumb)
                                        <img src="{{ $thumb->image_url }}" alt="" class="w-9 h-9 rounded-lg object-cover border border-[#13131A]">
                                    @empty
                                        <span class="text-xs text-[#6E6E7E]">ยังไม่มีรูป</span>
                                    @endforelse
                                </div>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap text-xs text-[#C4B5FD] font-medium">
                                {{ $cat->images->count() }} รูป
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-md border text-[11px] {{ $cat->is_active ? 'bg-emerald-500/15 text-emerald-300 border-emerald-500/30' : 'bg-white/5 text-[#8E8E9E] border-white/10' }}">
                                    {{ $cat->is_active ? 'เปิดแสดง' : 'ซ่อน' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <button
                                        type="button"
                                        @click='openGalleryModal(@json($galleryPayload))'
                                        class="px-3 py-1.5 rounded-lg bg-[#1A1A25] border border-white/[0.09] text-xs font-medium text-[#E4E4EC] hover:border-[#A78BFA]/50 hover:text-white transition-colors"
                                    >
                                        แก้ไข / เพิ่มรูป
                                    </button>
                                    <form method="POST" action="{{ route('admin.gallery.destroy', $cat) }}" @submit.prevent="deleteContentAjax($event, 'ยืนยันลบหมวดหมู่แกลเลอรีนี้?', 'รูปภาพทั้งหมดภายในหมวดหมู่นี้จะถูกลบด้วย', 'ลบหมวดหมู่')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" :disabled="saving" class="px-3 py-1.5 rounded-lg bg-rose-500/10 border border-rose-500/25 text-xs text-rose-300 hover:bg-rose-500/20 disabled:opacity-50 transition-colors">
                                            ลบ
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center text-sm text-[#7D7D8E]">ยังไม่มีหมวดหมู่แกลเลอรี</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        @endif
    </div>

    @if ($items->hasPages())
        <div class="px-4 py-3 border-t border-white/[0.07]" data-ajax-pagination>
            {{ $items->links() }}
        </div>
    @endif
</div>
