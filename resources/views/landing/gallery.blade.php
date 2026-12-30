@extends('layouts.landing', [
    'solidNav' => true,
    'metaTitle' => __('landing.gallery.title') . ' | ' . ($settings['hotel_name'] ?? 'Aurelia Cove'),
    'metaDescription' => __('landing.gallery.subtitle'),
    'metaImage' => '/images/banners/lifestyle.jpg',
])

@php
    $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
    $activeBadge = $selectedCategory ? $selectedCategory->displayName() : __('landing.gallery.all');
    $lightboxItems = $images->map(fn ($img) => [
        'url' => $img->image_url,
        'title' => $img->title ?: $hotelName,
        'category' => $img->category ? $img->category->displayName() : '',
    ])->values();
@endphp

@section('content')
    <section
        x-data="{
            items: @js($lightboxItems),
            activeIndex: null,
            touchStartX: 0,
            openLightbox(idx) {
                this.activeIndex = idx;
                document.body.style.overflow = 'hidden';
                this.$nextTick(() => this.scrollThumbIntoView());
            },
            closeLightbox() {
                this.activeIndex = null;
                document.body.style.overflow = '';
            },
            select(idx) {
                this.activeIndex = idx;
                this.$nextTick(() => this.scrollThumbIntoView());
            },
            next() {
                if (this.activeIndex === null || !this.items.length) return;
                this.activeIndex = (this.activeIndex + 1) % this.items.length;
                this.$nextTick(() => this.scrollThumbIntoView());
            },
            prev() {
                if (this.activeIndex === null || !this.items.length) return;
                this.activeIndex = (this.activeIndex - 1 + this.items.length) % this.items.length;
                this.$nextTick(() => this.scrollThumbIntoView());
            },
            scrollThumbIntoView() {
                const strip = this.$refs.thumbStrip;
                if (!strip || this.activeIndex === null) return;
                const el = strip.children[this.activeIndex];
                if (el) {
                    el.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }
            },
            onTouchStart(e) {
                this.touchStartX = e.changedTouches[0].screenX;
            },
            onTouchEnd(e) {
                const diff = e.changedTouches[0].screenX - this.touchStartX;
                if (Math.abs(diff) > 45) {
                    diff < 0 ? this.next() : this.prev();
                }
            },
            get current() {
                return this.activeIndex !== null ? this.items[this.activeIndex] : null;
            }
        }"
        @keydown.escape.window="closeLightbox()"
        @keydown.arrow-right.window="next()"
        @keydown.arrow-left.window="prev()"
        class="bg-[#FBF8F3] min-h-[75dvh] pt-28 sm:pt-32 lg:pt-36 pb-16 sm:pb-24"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            {{-- Centered Editorial Heading --}}
            @php
                $visualEdit = request()->boolean('visual_edit') && auth('admin')->check();
            @endphp
            <div class="text-center max-w-2xl mx-auto hero-enter hero-enter-1">
                <p
                    @if ($visualEdit) data-visual-key="gallery_page_eyebrow" data-visual-label="แท็กไลน์หน้าแกลเลอรี" @endif
                    class="text-[11px] sm:text-xs uppercase tracking-[0.26em] text-[#8E633A] font-semibold inline-block"
                >
                    {{ $settings['gallery_page_eyebrow'] ?? __('landing.gallery.eyebrow') }}
                </p>
                <h1
                    @if ($visualEdit) data-visual-key="gallery_page_title" data-visual-label="หัวข้อหน้าแกลเลอรี" @endif
                    class="font-display font-semibold text-4xl sm:text-5xl lg:text-[3.5rem] text-[#241D18] leading-tight mt-3"
                >
                    {{ $settings['gallery_page_title'] ?? __('landing.gallery.title') }}
                </h1>
                <p
                    @if ($visualEdit) data-visual-key="gallery_page_subtitle" data-visual-label="คำอธิบายหน้าแกลเลอรี" @endif
                    class="text-sm sm:text-base text-[#6E6257] mt-3 leading-relaxed"
                >
                    {{ $settings['gallery_page_subtitle'] ?? __('landing.gallery.subtitle') }}
                </p>
            </div>

            {{-- Category Filter Pills --}}
            <div class="mt-9 sm:mt-11 flex flex-wrap items-center justify-center gap-2.5 sm:gap-3 hero-enter hero-enter-2" role="navigation" aria-label="Gallery categories">
                <a
                    href="{{ route('landing.gallery') }}"
                    class="inline-flex items-center justify-center min-h-[42px] px-5 rounded-full text-xs sm:text-sm font-medium transition-all duration-200 {{ !$selectedCategory ? 'bg-[#8E633A] text-[#FBF8F3] shadow-sm border border-[#8E633A]' : 'bg-white text-[#241D18] border border-[#E4D9CA] hover:border-[#8E633A] hover:text-[#8E633A]' }}"
                    style="font-family: var(--font-sans);"
                >
                    {{ __('landing.gallery.all') }} ({{ $totalCount }})
                </a>

                @foreach($categories as $category)
                    @php $isActive = $selectedCategory && $selectedCategory->id === $category->id; @endphp
                    <a
                        href="{{ route('landing.gallery', ['category' => $category->slug]) }}"
                        class="inline-flex items-center justify-center min-h-[42px] px-5 rounded-full text-xs sm:text-sm font-medium transition-all duration-200 {{ $isActive ? 'bg-[#8E633A] text-[#FBF8F3] shadow-sm border border-[#8E633A]' : 'bg-white text-[#241D18] border border-[#E4D9CA] hover:border-[#8E633A] hover:text-[#8E633A]' }}"
                        style="font-family: var(--font-sans);"
                    >
                        {{ $category->displayName() }} ({{ $category->active_images_count }})
                    </a>
                @endforeach
            </div>

            {{-- 3-Column Photo Grid --}}
            @if($images->isEmpty())
                <div data-reveal class="mt-12 bg-white border border-[#E4D9CA] rounded-2xl p-12 text-center">
                    <p class="font-display text-2xl sm:text-3xl text-[#241D18]">{{ __('landing.gallery.empty') }}</p>
                </div>
            @else
                <div class="mt-10 sm:mt-12 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                    @foreach($images as $idx => $image)
                        <button
                            type="button"
                            @click="openLightbox({{ $idx }})"
                            data-reveal
                            data-delay="{{ ($idx % 3) + 1 }}"
                            class="card-luxury group relative block w-full aspect-[4/3] rounded-2xl overflow-hidden bg-[#241D18] border border-[#E4D9CA] text-left focus:outline-none focus:ring-2 focus:ring-[#8E633A]"
                        >
                            <img
                                src="{{ $image->image_url }}"
                                alt="{{ $image->title ?: $hotelName }}"
                                width="1000"
                                height="750"
                                loading="lazy"
                                class="absolute inset-0 w-full h-full object-cover"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-[#17120F]/75 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300" aria-hidden="true"></div>

                            <div class="absolute inset-x-4 bottom-4 translate-y-2 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-300 text-[#FBF8F3]">
                                @if($image->category)
                                    <p class="text-[10px] uppercase tracking-[0.18em] text-[#DFC09B]">{{ $image->category->displayName() }}</p>
                                @endif
                                @if($image->title)
                                    <p class="font-display text-xl leading-snug mt-0.5">{{ $image->title }}</p>
                                @endif
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Gallery Lightbox Card Modal (รองรับทั้ง Desktop และ Mobile App Swipe + Thumbnail Strip) --}}
        <template x-teleport="body">
            <div
                x-show="current !== null"
                x-cloak
                x-transition.opacity.duration.200ms
                class="fixed inset-0 z-[100] flex items-center justify-center p-2.5 sm:p-5 bg-[#17120F]/75 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="{{ __('landing.gallery.title') }}"
                @click.self="closeLightbox()"
                style="font-family: var(--font-sans);"
            >
                <div
                    x-show="current !== null"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-95"
                    class="w-full max-w-5xl max-h-[92dvh] bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col border border-[#E4D9CA]"
                >
                    {{-- Header --}}
                    <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-[#EFE4D6] flex items-start sm:items-center justify-between gap-3 bg-white shrink-0">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base sm:text-lg font-bold text-[#241D18] leading-tight">
                                    {{ app()->getLocale() === 'en' ? 'Photo Gallery' : 'แกลเลอรีภาพ' }}
                                </h2>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-[#F5EDE2] text-[#8E633A]">
                                    <span x-text="current && current.category ? current.category : @js($activeBadge)"></span>
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-[#6E6257] mt-0.5 truncate" x-text="current ? current.title : @js($hotelName)"></p>
                        </div>

                        <button
                            type="button"
                            @click="closeLightbox()"
                            aria-label="{{ __('landing.gallery.close') }}"
                            class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[#F8F5F0] text-[#241D18] flex items-center justify-center hover:bg-[#241D18] hover:text-[#FBF8F3] transition-colors shrink-0"
                        >
                            <x-icon name="close" class="w-4 h-4 sm:w-5 sm:h-5" stroke="1.8" />
                        </button>
                    </div>

                    {{-- Main Image Stage (Swipe ได้บนมือถือ) --}}
                    <div
                        class="relative flex-1 min-h-0 bg-[#FBF8F3] flex items-center justify-center overflow-hidden select-none"
                        @touchstart.passive="onTouchStart($event)"
                        @touchend.passive="onTouchEnd($event)"
                    >
                        <template x-if="current">
                            <img
                                :src="current.url"
                                :alt="current.title"
                                class="max-h-[58dvh] sm:max-h-[64dvh] w-full object-contain"
                            >
                        </template>

                        {{-- Prev / Next Buttons --}}
                        <button
                            type="button"
                            @click="prev()"
                            x-show="items.length > 1"
                            aria-label="{{ __('landing.gallery.prev') }}"
                            class="absolute left-2.5 sm:left-4 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/90 text-[#241D18] shadow-md border border-[#E4D9CA] flex items-center justify-center hover:bg-[#241D18] hover:text-[#FBF8F3] hover:border-[#241D18] transition-colors"
                        >
                            <x-icon name="arrow-left" class="w-4 h-4" stroke="1.8" />
                        </button>

                        <button
                            type="button"
                            @click="next()"
                            x-show="items.length > 1"
                            aria-label="{{ __('landing.gallery.next') }}"
                            class="absolute right-2.5 sm:right-4 top-1/2 -translate-y-1/2 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/90 text-[#241D18] shadow-md border border-[#E4D9CA] flex items-center justify-center hover:bg-[#241D18] hover:text-[#FBF8F3] hover:border-[#241D18] transition-colors"
                        >
                            <x-icon name="arrow-right" class="w-4 h-4" stroke="1.8" />
                        </button>

                        {{-- Floating Counter Pill (Bottom Left ตาม Reference) --}}
                        <div class="absolute bottom-3 left-3 sm:bottom-4 sm:left-4 px-3 py-1 rounded-full bg-[#17120F]/75 backdrop-blur-sm text-white text-xs font-medium tabular-nums">
                            <span x-text="activeIndex !== null ? `${activeIndex + 1} / ${items.length}` : ''"></span>
                        </div>
                    </div>

                    {{-- Bottom Thumbnail Strip --}}
                    <div
                        class="bg-white border-t border-[#EFE4D6] px-3 sm:px-5 py-3 shrink-0"
                        style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));"
                    >
                        <div x-ref="thumbStrip" class="snap-scroller flex items-center gap-2 sm:gap-2.5 overflow-x-auto pb-0.5">
                            <template x-for="(item, idx) in items" :key="idx">
                                <button
                                    type="button"
                                    @click="select(idx)"
                                    :aria-label="item.title"
                                    class="relative w-16 sm:w-20 aspect-[4/3] rounded-lg overflow-hidden shrink-0 transition-all duration-200 focus:outline-none"
                                    :class="activeIndex === idx ? 'ring-2 ring-[#8E633A] ring-offset-1 opacity-100' : 'opacity-55 hover:opacity-100'"
                                >
                                    <img :src="item.url" :alt="item.title" class="w-full h-full object-cover">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </section>
@endsection
