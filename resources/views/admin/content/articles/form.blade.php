@extends('layouts.admin', ['activeNav' => 'content_articles', 'pageTitle' => $article->exists ? 'แก้ไขบทความ' : 'เขียนบทความใหม่'])

@section('title', $article->exists ? 'แก้ไขบทความ' : 'เขียนบทความใหม่')

@section('content')
    @php
        $initialBlocks = old('content_blocks')
            ? json_decode((string) old('content_blocks'), true)
            : ($article->content ?: [['type' => 'paragraph', 'text' => '']]);
        $initialBlocksEn = old('content_blocks_en')
            ? json_decode((string) old('content_blocks_en'), true)
            : ($article->content_en ?: [['type' => 'paragraph', 'text' => '']]);
    @endphp

    <div
        class="max-w-5xl space-y-6"
        x-data="{
            mode: 'edit',
            langTab: 'th',
            title: {{ Js::from(old('title', $article->title)) }},
            titleEn: {{ Js::from(old('title_en', $article->title_en)) }},
            excerpt: {{ Js::from(old('excerpt', $article->excerpt)) }},
            excerptEn: {{ Js::from(old('excerpt_en', $article->excerpt_en)) }},
            category: {{ Js::from(old('category', $article->category ?? 'Lifestyle')) }},
            readingMinutes: {{ (int) old('reading_minutes', $article->reading_minutes ?? 4) }},
            coverPreview: {{ Js::from(old('cover_image_path', $article->cover_image ?: '/images/articles/article-lifestyle.jpg')) }},
            blocks: {{ Js::from(is_array($initialBlocks) && count($initialBlocks) ? $initialBlocks : [['type' => 'paragraph', 'text' => '']]) }},
            blocksEn: {{ Js::from(is_array($initialBlocksEn) && count($initialBlocksEn) ? $initialBlocksEn : [['type' => 'paragraph', 'text' => '']]) }},

            activeBlocks() {
                return this.langTab === 'en' ? this.blocksEn : this.blocks;
            },
            addBlock(type) {
                this.activeBlocks().push({ type, text: '' });
            },
            moveUp(i) {
                const arr = this.activeBlocks();
                if (i <= 0) return;
                [arr[i - 1], arr[i]] = [arr[i], arr[i - 1]];
            },
            moveDown(i) {
                const arr = this.activeBlocks();
                if (i >= arr.length - 1) return;
                [arr[i + 1], arr[i]] = [arr[i], arr[i + 1]];
            },
            removeBlock(i) {
                const arr = this.activeBlocks();
                if (arr.length <= 1) return;
                arr.splice(i, 1);
            },
            handleCoverPick(e) {
                const file = e.target.files[0];
                if (file) this.coverPreview = URL.createObjectURL(file);
            }
        }"
    >
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-medium text-[#F4F4F6]">{{ $article->exists ? 'แก้ไขบทความ' : 'เขียนบทความใหม่' }}</h1>
                <p class="text-xs text-[#8E8E9E] mt-1">เขียนบทความแยกได้ 2 ภาษา (TH/EN) พร้อมจัดเรียง Block และ Live Preview</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex p-1 rounded-xl bg-[#13131A] border border-white/[0.08]">
                    <button type="button" @click="langTab = 'th'" :class="langTab === 'th' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E]'" class="px-3 py-1.5 rounded-lg text-xs font-medium">TH</button>
                    <button type="button" @click="langTab = 'en'" :class="langTab === 'en' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E]'" class="px-3 py-1.5 rounded-lg text-xs font-medium">EN</button>
                </div>
                <div class="inline-flex p-1 rounded-xl bg-[#13131A] border border-white/[0.08]">
                    <button type="button" @click="mode = 'edit'" :class="mode === 'edit' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E]'" class="px-3 py-1.5 rounded-lg text-xs font-medium">โหมดแก้ไข</button>
                    <button type="button" @click="mode = 'preview'" :class="mode === 'preview' ? 'bg-[#A78BFA]/20 text-[#DDD6FE]' : 'text-[#8E8E9E]'" class="px-3 py-1.5 rounded-lg text-xs font-medium">Live Preview</button>
                </div>
                <a href="{{ route('admin.content.index', ['tab' => 'articles']) }}" class="px-3.5 py-2 rounded-xl bg-[#15151C] border border-white/[0.08] text-xs text-[#D4D4DD] hover:text-white">&larr; กลับ</a>
            </div>
        </div>

        @if ($errors->any())
            <div class="px-4 py-3 rounded-xl bg-rose-500/15 border border-rose-500/30 text-xs text-rose-300">
                {{ $errors->first() }}
            </div>
        @endif

        <form
            method="POST"
            action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}"
            enctype="multipart/form-data"
            class="space-y-6"
        >
            @csrf
            @if ($article->exists) @method('PUT') @endif
            <input type="hidden" name="content_blocks" :value="JSON.stringify(blocks)">
            <input type="hidden" name="content_blocks_en" :value="JSON.stringify(blocksEn)">

            {{-- Edit Mode --}}
            <div x-show="mode === 'edit'" class="space-y-6">
                <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                    <div x-show="langTab === 'th'" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">หัวข้อบทความ (TH) *</label>
                                <input type="text" name="title" x-model="title" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">URL Slug (TH) *</label>
                                <input type="text" name="slug" value="{{ old('slug', $article->slug) }}" required placeholder="the-art-of-slow-living" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">คำอธิบายย่อย (Excerpt TH)</label>
                            <textarea name="excerpt" x-model="excerpt" rows="2" maxlength="320" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                        </div>
                    </div>

                    <div x-show="langTab === 'en'" x-cloak class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">Article Title (EN)</label>
                                <input type="text" name="title_en" x-model="titleEn" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-xs text-[#C8C8D4] mb-1.5">URL Slug (EN)</label>
                                <input type="text" name="slug_en" value="{{ old('slug_en', $article->slug_en) }}" placeholder="the-art-of-slow-living" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm font-mono text-white focus:border-[#A78BFA] focus:ring-0">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">Excerpt (EN)</label>
                            <textarea name="excerpt_en" x-model="excerptEn" rows="2" maxlength="320" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-white/[0.06]">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">หมวดหมู่ *</label>
                            <select name="category" x-model="category" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                                @foreach (['Lifestyle', 'Architecture', 'Culinary', 'Wellness'] as $cat)
                                    <option value="{{ $cat }}">{{ $cat }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">เวลาอ่าน (นาที)</label>
                            <input type="number" min="1" max="60" name="reading_minutes" x-model="readingMinutes" required class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">วันที่เผยแพร่</label>
                            <input type="date" name="published_at" value="{{ old('published_at', $article->published_at?->format('Y-m-d') ?? now()->toDateString()) }}" class="w-full px-3.5 py-2 rounded-xl bg-[#0E0E13] border border-white/[0.09] text-sm text-white focus:border-[#A78BFA] focus:ring-0">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                        <div>
                            <label class="block text-xs text-[#C8C8D4] mb-1.5">อัปโหลดภาพปก 1 รูป (เฉพาะ JPG, PNG, WEBP ไม่เกิน 5MB — ไม่รับ GIF)</label>
                            <input type="file" name="cover_image_file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" @change="handleCoverPick($event)" class="w-full text-xs text-[#C8C8D4] file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-[#A78BFA]/20 file:text-[#DDD6FE]">
                            <input type="hidden" name="cover_image_path" value="{{ old('cover_image_path', $article->cover_image) }}">
                        </div>
                        <div class="flex flex-wrap items-center gap-6">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $article->is_active)) class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                                <span class="text-xs text-[#D4D4DD]">เผยแพร่</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="hidden" name="is_featured" value="0">
                                <input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $article->is_featured)) class="rounded bg-[#0E0E13] border-white/20 text-[#A78BFA]">
                                <span class="text-xs text-[#D4D4DD]">บทความเด่น</span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Structured Block Editor --}}
                <div class="p-6 rounded-2xl bg-[#13131A] border border-white/[0.07] space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/[0.06] pb-3">
                        <h2 class="text-sm font-medium text-white" x-text="langTab === 'en' ? 'English Content (Block Editor EN)' : 'เนื้อหาบทความภาษาไทย (Block Editor TH)'"></h2>
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" @click="addBlock('heading')" class="px-3 py-1.5 rounded-lg bg-[#1A1A25] border border-white/10 text-xs text-[#DDD6FE] hover:border-[#A78BFA]/50">+ หัวข้อย่อย</button>
                            <button type="button" @click="addBlock('paragraph')" class="px-3 py-1.5 rounded-lg bg-[#1A1A25] border border-white/10 text-xs text-[#DDD6FE] hover:border-[#A78BFA]/50">+ ย่อหน้า</button>
                            <button type="button" @click="addBlock('quote')" class="px-3 py-1.5 rounded-lg bg-[#A78BFA]/15 border border-[#A78BFA]/35 text-xs text-[#DDD6FE] hover:bg-[#A78BFA]/25">+ กรอบคำคม</button>
                        </div>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(block, idx) in activeBlocks()" :key="langTab + '-' + idx">
                            <div class="p-4 rounded-xl bg-[#0E0E13] border border-white/[0.08] space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <select x-model="block.type" class="px-2.5 py-1 rounded-lg bg-[#16161F] border border-white/10 text-xs text-[#C4B5FD]">
                                        <option value="paragraph">ย่อหน้า (Paragraph)</option>
                                        <option value="heading">หัวข้อย่อย (Heading)</option>
                                        <option value="quote">กรอบเน้นข้อความ / คำคม (Quote Box)</option>
                                    </select>
                                    <div class="flex items-center gap-1.5 text-xs">
                                        <button type="button" @click="moveUp(idx)" class="px-2 py-1 rounded bg-white/5 text-[#9D9DAE] hover:text-white">&uarr;</button>
                                        <button type="button" @click="moveDown(idx)" class="px-2 py-1 rounded bg-white/5 text-[#9D9DAE] hover:text-white">&darr;</button>
                                        <button type="button" @click="removeBlock(idx)" class="px-2 py-1 rounded bg-rose-500/15 text-rose-300 hover:bg-rose-500/25">ลบ</button>
                                    </div>
                                </div>
                                <textarea x-model="block.text" :rows="block.type === 'heading' ? 1 : 3" placeholder="พิมพ์ข้อความของบล็อกนี้..." class="w-full px-3.5 py-2 rounded-xl bg-[#13131A] border border-white/[0.08] text-sm text-white focus:border-[#A78BFA] focus:ring-0"></textarea>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Live Preview Mode (Warm Luxury Article View) --}}
            <div x-show="mode === 'preview'" x-cloak class="rounded-2xl bg-[#FAF7F2] text-[#241D18] p-6 sm:p-10 space-y-6 border border-white/10">
                <div class="rounded-xl overflow-hidden aspect-[16/8] bg-[#E4D9CA]">
                    <img :src="coverPreview" alt="Preview" class="w-full h-full object-cover">
                </div>
                <div class="space-y-3">
                    <span class="inline-block px-3 py-1 rounded-full bg-[#EFE8DD] text-xs uppercase tracking-widest text-[#8E633A]" x-text="category"></span>
                    <h2 class="font-display text-3xl sm:text-4xl font-normal" x-text="(langTab === 'en' && titleEn) ? titleEn : (title || 'หัวข้อบทความ')"></h2>
                    <p class="text-sm text-[#6E6257]" x-text="(langTab === 'en' && excerptEn) ? excerptEn : excerpt"></p>
                </div>
                <hr class="border-[#E4D9CA]">
                <div class="space-y-4">
                    <template x-for="(block, idx) in activeBlocks()" :key="'prev-' + langTab + '-' + idx">
                        <div>
                            <h3 x-show="block.type === 'heading'" class="font-display text-2xl text-[#241D18] pt-2" x-text="block.text"></h3>
                            <p x-show="block.type === 'paragraph'" class="text-[15px] leading-relaxed text-[#463B32]" x-text="block.text"></p>
                            <blockquote x-show="block.type === 'quote'" class="p-4 rounded-xl bg-[#EFE8DD]/80 border-l-4 border-[#8E633A] italic text-[#241D18]" x-text="block.text"></blockquote>
                        </div>
                    </template>
                </div>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route('admin.content.index', ['tab' => 'articles']) }}" class="px-4 py-2.5 rounded-xl bg-[#1A1A25] text-xs font-medium text-[#C8C8D4] hover:text-white">ยกเลิก</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#A78BFA] hover:bg-[#9370F8] text-[#0B0B0F] text-xs font-semibold transition-colors">
                    บันทึกบทความ
                </button>
            </div>
        </form>
    </div>
@endsection
