@extends('layouts.landing')

@php
    $visualEdit = request()->boolean('visual_edit') && auth('admin')->check();
    $vAttr = fn (string $key, string $label) => $visualEdit
        ? new \Illuminate\Support\HtmlString('data-visual-key="'.e($key).'" data-visual-label="'.e($label).'"')
        : '';

    $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
    $tagline = $settings['hotel_tagline'] ?? __('landing.hero.tagline');
    $heroTitle = $settings['hero_title'] ?? __('landing.hero.title');
    $heroSubtitle = $settings['hero_subtitle'] ?? __('landing.hero.subtitle');
    $heroImage = $settings['hero_image'] ?? '/images/hero/hero.jpg';
    $roomsEyebrow = $settings['rooms_eyebrow'] ?? __('landing.rooms_section.eyebrow');
    $roomsTitle1 = $settings['rooms_title_line1'] ?? __('landing.rooms_section.title_line1');
    $roomsTitle2 = $settings['rooms_title_line2'] ?? __('landing.rooms_section.title_line2');
    $roomsDesc = $settings['rooms_desc'] ?? __('landing.rooms_section.desc', ['hotel' => $hotelName]);
    $expEyebrow = $settings['exp_eyebrow'] ?? __('landing.experience.eyebrow');
    $expTitle1 = $settings['exp_title_line1'] ?? __('landing.experience.title_line1');
    $expTitle2 = $settings['exp_title_line2'] ?? __('landing.experience.title_line2');
    $expDesc = $settings['exp_desc'] ?? __('landing.experience.desc');
    $expImage = $settings['exp_image'] ?? '/images/banners/lifestyle.jpg';
    $diningTitle = $settings['dining_title'] ?? __('landing.dining.title');
    $diningDesc = $settings['dining_desc'] ?? __('landing.dining.desc');
    $ctaTitle = $settings['cta_title'] ?? __('landing.cta_banner.title');
    $ctaImage = $settings['cta_image'] ?? '/images/banners/cta-banner.jpg';

    $heroSlides = [
        ['image' => $heroImage, 'alt' => $hotelName . ' cliffside infinity terrace'],
        ['image' => $settings['hero_slide_2'] ?? '/images/hero/hero-suite.jpg', 'alt' => $hotelName . ' bedroom suite'],
        ['image' => $settings['hero_slide_3'] ?? '/images/hero/hero-pool.jpg', 'alt' => $hotelName . ' olive pool villa courtyard'],
        ['image' => $settings['hero_slide_4'] ?? '/images/hero/hero-bath.jpg', 'alt' => $hotelName . ' travertine stone bathroom'],
        ['image' => $settings['hero_slide_5'] ?? '/images/hero/hero-dining.jpg', 'alt' => $hotelName . ' cliffside dining pavilion'],
        ['image' => $settings['hero_slide_6'] ?? '/images/hero/hero-bar.jpg', 'alt' => $hotelName . ' sunset lounge bar'],
    ];
    $lineUrl = $settings['line_oa_url'] ?? '#';
    $phone = $settings['contact_phone'] ?? '';

    $btnHeroRooms = $settings['btn_hero_rooms'] ?? __('landing.hero.cta_rooms');
    $btnBookLine = $settings['btn_book_line'] ?? __('landing.nav.book_line');
    $btnRoomsAll = $settings['btn_rooms_all'] ?? __('landing.rooms_section.cta');
    $btnExpArticles = $settings['btn_exp_articles'] ?? __('landing.experience.cta');
    $btnExpGallery = $settings['btn_exp_gallery'] ?? __('landing.gallery.view_all');
    $btnDiningGallery = $settings['btn_dining_gallery'] ?? __('landing.dining.cta');

    $features = [
        ['key' => 'feature_1', 'icon' => 'palm', 'label' => $settings['feature_1'] ?? __('landing.features.resort')],
        ['key' => 'feature_2', 'icon' => 'diamond', 'label' => $settings['feature_2'] ?? __('landing.features.experience')],
        ['key' => 'feature_3', 'icon' => 'cloche', 'label' => $settings['feature_3'] ?? __('landing.features.dining')],
        ['key' => 'feature_4', 'icon' => 'plane', 'label' => $settings['feature_4'] ?? __('landing.features.travel')],
    ];

    $experiences = [
        ['key' => 'exp_item_1', 'icon' => 'sun', 'label' => $settings['exp_item_1'] ?? __('landing.experience.item_stays')],
        ['key' => 'exp_item_2', 'icon' => 'palm', 'label' => $settings['exp_item_2'] ?? __('landing.experience.item_tours')],
        ['key' => 'exp_item_3', 'icon' => 'cloche', 'label' => $settings['exp_item_3'] ?? __('landing.experience.item_dining')],
        ['key' => 'exp_item_4', 'icon' => 'lotus', 'label' => $settings['exp_item_4'] ?? __('landing.experience.item_wellness')],
    ];

    $diningTiles = [
        ['key' => 'dining_tile_1', 'label' => 'ภาพห้องอาหาร 1', 'image' => $settings['dining_tile_1'] ?? '/images/dining/dining-terrace.jpg', 'alt' => $hotelName . ' cliffside dining terrace'],
        ['key' => 'dining_tile_2', 'label' => 'ภาพห้องอาหาร 2', 'image' => $settings['dining_tile_2'] ?? '/images/dining/dining-course.jpg', 'alt' => $hotelName . ' signature dish'],
        ['key' => 'dining_tile_3', 'label' => 'ภาพห้องอาหาร 3', 'image' => $settings['dining_tile_3'] ?? '/images/dining/dining-lounge.jpg', 'alt' => $hotelName . ' arched bar & lounge'],
        ['key' => 'dining_tile_4', 'label' => 'ภาพห้องอาหาร 4', 'image' => $settings['dining_tile_4'] ?? '/images/dining/dining-plate.jpg', 'alt' => $hotelName . ' twilight coastal feast'],
    ];
@endphp

@push('head')
    <link rel="preload" as="image" href="{{ $heroImage }}" fetchpriority="high">
@endpush

@section('content')
    {{-- 1) Hero Background 6-Shot Smooth Reel (เปลี่ยนภาพอัตโนมัติทุก 4.5 วินาที, transition 0.55s, กันภาพแตกบนจอ Ultrawide) --}}
    <section
        class="relative isolate overflow-hidden bg-espresso-deep text-ivory"
        x-data="heroReel({{ count($heroSlides) }}, 4500)"
    >
        <div class="absolute inset-0 -z-10 pointer-events-none bg-espresso-deep">
            <div class="hero-media-stage">
                <div data-parallax="0.14" class="parallax-media-hero absolute -top-7 -bottom-7 inset-x-0">
                    @foreach($heroSlides as $i => $slide)
                        <img
                            src="{{ $slide['image'] }}"
                            alt="{{ $slide['alt'] }}"
                            width="1344"
                            height="756"
                            @if($i === 0) fetchpriority="high" @else loading="eager" decoding="async" @endif
                            :class="{ 'is-active': active === {{ $i }} }"
                            class="hero-reel-slide hero-pan-{{ $i % 6 }} {{ $i === 0 ? 'is-active' : '' }} absolute inset-0 w-full h-full object-cover object-[60%_center]"
                        >
                    @endforeach
                </div>
            </div>
        </div>
        <div class="hero-overlay absolute inset-0 -z-10" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-28 sm:pt-40 lg:pt-44 pb-10 sm:pb-12 lg:pb-10 min-h-[560px] sm:min-h-[680px] lg:min-h-[760px] flex flex-col">
            @if ($visualEdit)
                <button
                    type="button"
                    {{ $vAttr('hero_image', 'ภาพปกหน้าแรก (Hero Image)') }}
                    class="self-end mb-4 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/95 text-[#241D18] border border-[#C8A47E] shadow-[0_8px_24px_rgba(0,0,0,0.35)] hover:bg-[#FAF7F2] text-xs font-semibold transition-all"
                >
                    <span>✎ เปลี่ยนภาพปกหน้าแรก</span>
                </button>
            @endif
            <div class="max-w-xl my-auto lg:my-0">
                <div class="hero-enter hero-enter-1 inline-block" {{ $vAttr('hotel_tagline', 'แท็กไลน์ส่วนหัว') }}>
                    <x-landing.eyebrow :dark="true">{{ $tagline }}</x-landing.eyebrow>
                </div>
                <h1 {{ $vAttr('hero_title', 'หัวข้อหลักหน้าแรก') }} class="hero-enter hero-enter-2 font-display font-normal text-[2.75rem] leading-[1.02] sm:text-6xl lg:text-[5.4rem] lg:leading-[0.98] tracking-tight mt-5 sm:mt-6 text-balance">
                    {{ $heroTitle }}
                </h1>
                @if($heroSubtitle)
                    <p {{ $vAttr('hero_subtitle', 'คำโปรยหน้าแรก') }} class="hero-enter hero-enter-3 font-display italic text-lg sm:text-xl lg:text-[1.4rem] text-ivory/85 leading-snug mt-4 sm:mt-6 max-w-lg text-pretty">{{ $heroSubtitle }}</p>
                @endif

                {{-- Mobile Hero CTAs --}}
                <div class="hero-enter hero-enter-4 mt-7 flex sm:hidden flex-col gap-3">
                    <span class="inline-block w-full" {{ $vAttr('btn_book_line', 'ปุ่มจองห้องพักผ่าน LINE') }}>
                        <x-landing.button :href="$lineUrl" variant="gold-line" :external="true" class="btn-gold-pulse w-full !px-6">
                            <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                            {{ $btnBookLine }}
                        </x-landing.button>
                    </span>

                    <div class="grid grid-cols-2 items-center gap-2.5">
                        <span class="inline-block w-full" {{ $vAttr('btn_hero_rooms', 'ปุ่มหน้าแรก: ดูห้องพักแนะนำ') }}>
                            <x-landing.button href="#rooms" variant="light" class="w-full !px-3.5">
                                {{ $btnHeroRooms }}
                            </x-landing.button>
                        </span>
                        @if($phone)
                            <span class="inline-block w-full" {{ $vAttr('contact_phone', 'เบอร์โทรติดต่อ') }}>
                                <x-landing.button :href="null" variant="gold-outline" :arrow="false" class="w-full !px-3 whitespace-nowrap">
                                    <x-icon name="phone" class="w-4 h-4 text-bronze-light" stroke="1.5" />
                                    <span>{{ __('landing.hero.call', ['phone' => $phone]) }}</span>
                                </x-landing.button>
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Desktop Hero CTAs --}}
                <div class="hero-enter hero-enter-4 mt-9 hidden sm:flex flex-wrap items-center gap-3.5">
                    <span class="inline-block" {{ $vAttr('btn_hero_rooms', 'ปุ่มหน้าแรก: ดูห้องพักแนะนำ') }}>
                        <x-landing.button href="#rooms" variant="light">{{ $btnHeroRooms }}</x-landing.button>
                    </span>
                    @if($phone)
                        <span class="inline-block" {{ $vAttr('contact_phone', 'เบอร์โทรติดต่อ') }}>
                            <x-landing.button :href="null" variant="gold-outline" :arrow="false">
                                <x-icon name="phone" class="w-4 h-4 text-bronze-light" stroke="1.5" />
                                <span>{{ __('landing.hero.call', ['phone' => $phone]) }}</span>
                            </x-landing.button>
                        </span>
                    @endif
                </div>
            </div>

            {{-- Desktop Bottom Bar (ไม่มีปุ่มกดเลื่อนสไลด์) --}}
            <div class="hero-enter hero-enter-5 hidden sm:flex mt-auto pt-14 items-end justify-end">
                <span class="inline-block" {{ $vAttr('btn_book_line', 'ปุ่มจองห้องพักผ่าน LINE') }}>
                    <x-landing.button :href="$lineUrl" variant="gold-line" :external="true" class="btn-gold-pulse">
                        <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                        {{ $btnBookLine }}
                    </x-landing.button>
                </span>
            </div>
        </div>
    </section>

    {{-- 2) Feature Strip 4 ช่อง + ไอคอนเส้น (ปรับ Responsive บนมือถือไม่ให้ข้อความชนขอบ) --}}
    <section class="bg-sand border-b border-espresso/10" aria-label="Highlights">
        <ul class="max-w-7xl mx-auto px-2 sm:px-6 lg:px-10 grid grid-cols-2 lg:grid-cols-4">
            @foreach($features as $i => $feature)
                <li {{ $vAttr($feature['key'], 'การ์ดจุดเด่น '.($i + 1)) }} data-reveal data-delay="{{ $i + 1 }}" @class([
                    'feature-item flex flex-col sm:flex-row items-center justify-center lg:justify-start lg:pl-10 gap-2 sm:gap-3.5 px-3 py-5 lg:py-7 text-espresso text-center sm:text-left',
                    'border-l border-espresso/15' => $i % 2 === 1,
                    'lg:border-l lg:border-espresso/15' => $i === 2,
                    'border-t border-espresso/10 lg:border-t-0' => $i >= 2,
                    'lg:pl-0' => $i === 0,
                ])>
                    <x-icon :name="$feature['icon']" class="ambient-float ambient-float-delay-{{ $i }} w-7 h-7 sm:w-9 sm:h-9 shrink-0" stroke="1" />
                    <span class="text-xs sm:text-sm leading-snug sm:max-w-[8.5rem]">{{ $feature['label'] }}</span>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- 3) Discover Our Rooms (Quick Room Preview + Mobile Carousel) --}}
    <section id="rooms" class="bg-cream py-16 sm:py-20 lg:py-24 scroll-mt-4 overflow-hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 grid lg:grid-cols-12 gap-10 lg:gap-12 items-center">
            <div class="lg:col-span-4" data-reveal="left">
                <div class="inline-block" {{ $vAttr('rooms_eyebrow', 'หัวข้อย่อยโซนห้องพัก') }}>
                    <x-landing.eyebrow>{{ $roomsEyebrow }}</x-landing.eyebrow>
                </div>
                <h2 class="font-display font-normal text-[2.6rem] sm:text-5xl lg:text-[3.4rem] leading-[1.02] mt-5">
                    <span {{ $vAttr('rooms_title_line1', 'หัวข้อโซนห้องพัก (บรรทัด 1)') }}>{{ $roomsTitle1 }}</span><br><span {{ $vAttr('rooms_title_line2', 'หัวข้อโซนห้องพัก (บรรทัด 2)') }}>{{ $roomsTitle2 }}</span>
                </h2>
                <p {{ $vAttr('rooms_desc', 'คำอธิบายโซนห้องพัก') }} class="text-[15px] text-muted leading-relaxed mt-6 max-w-sm">
                    {{ $roomsDesc }}
                </p>
                <span class="inline-block mt-8" {{ $vAttr('btn_rooms_all', 'ปุ่มโซนห้องพัก: ดูห้องพักทั้งหมด') }}>
                    <x-landing.button :href="route('landing.rooms')" variant="dark">{{ $btnRoomsAll }}</x-landing.button>
                </span>
            </div>

            <div class="lg:col-span-8 min-w-0" x-data="roomCarousel({{ $featuredRooms->count() }})">
                <div
                    x-ref="track"
                    @scroll.debounce.60ms="sync()"
                    class="snap-scroller flex md:grid md:grid-cols-3 gap-4 overflow-x-auto md:overflow-visible snap-x snap-mandatory pb-2 pt-2"
                >
                    @foreach($featuredRooms as $idx => $room)
                        <x-landing.room-card
                            :room="$room"
                            :compact="true"
                            data-reveal
                            data-delay="{{ $idx + 1 }}"
                            class="w-[86%] sm:w-[68%] md:w-auto shrink-0 snap-start"
                        />
                    @endforeach
                </div>

                {{-- Carousel Controls (แสดงเฉพาะมือถือ/แท็บเล็ต < md) --}}
                <div class="mt-4 flex md:hidden items-center justify-between gap-4">
                    <div class="flex items-center gap-2" role="tablist" aria-label="Room slides">
                        @foreach($featuredRooms as $idx => $room)
                            <button
                                type="button"
                                @click="go({{ $idx }})"
                                :aria-current="active === {{ $idx }} ? 'true' : 'false'"
                                aria-label="Slide {{ $idx + 1 }}"
                                class="h-2 rounded-full transition-all duration-300"
                                :class="active === {{ $idx }} ? 'w-7 bg-bronze' : 'w-2 bg-espresso/25 hover:bg-espresso/45'"
                            ></button>
                        @endforeach
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-xs text-muted tabular-nums mr-1" style="font-family: var(--font-sans);" x-text="`0${active + 1} / 0${total}`"></span>
                        <button
                            type="button"
                            @click="go(active - 1)"
                            :disabled="active <= 0"
                            aria-label="Previous room"
                            class="w-9 h-9 rounded-full border border-bronze/50 bg-ivory text-espresso flex items-center justify-center hover:bg-espresso hover:text-ivory disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                        >
                            <x-icon name="arrow-left" class="w-4 h-4" stroke="1.5" />
                        </button>
                        <button
                            type="button"
                            @click="go(active + 1)"
                            :disabled="active >= total - 1"
                            aria-label="Next room"
                            class="w-9 h-9 rounded-full border border-bronze/50 bg-ivory text-espresso flex items-center justify-center hover:bg-espresso hover:text-ivory disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                        >
                            <x-icon name="arrow-right" class="w-4 h-4" stroke="1.5" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4) Experience Split --}}
    <section id="experience" class="bg-cream lg:pb-0 scroll-mt-4 overflow-hidden">
        <div class="grid lg:grid-cols-12 items-stretch">
            <a href="{{ route('landing.articles') }}" {{ $vAttr('exp_image', 'ภาพโซนไลฟ์สไตล์') }} class="lg:col-span-5 relative min-h-[320px] sm:min-h-[440px] overflow-hidden lg:rounded-r-[2rem] block group" data-reveal="left" aria-label="{{ __('landing.articles.title') }}">
                <img
                    src="{{ $expImage }}"
                    alt="{{ $hotelName }} lifestyle"
                    width="1152"
                    height="864"
                    loading="lazy"
                    data-parallax="0.18"
                    class="parallax-media absolute inset-0 w-full h-full object-cover"
                >
            </a>

            <div class="lg:col-span-7 px-4 sm:px-6 lg:px-12 xl:px-16 py-14 lg:py-20 grid md:grid-cols-12 gap-10 items-center">
                <div class="md:col-span-8" data-reveal>
                    <div class="inline-block" {{ $vAttr('exp_eyebrow', 'หัวข้อย่อยโซนประสบการณ์') }}>
                        <x-landing.eyebrow>{{ $expEyebrow }}</x-landing.eyebrow>
                    </div>
                    <h2 class="font-display font-normal text-[2.4rem] sm:text-5xl leading-[1.05] mt-5">
                        <span {{ $vAttr('exp_title_line1', 'หัวข้อโซนประสบการณ์ (บรรทัด 1)') }}>{{ $expTitle1 }}</span><br><span {{ $vAttr('exp_title_line2', 'หัวข้อโซนประสบการณ์ (บรรทัด 2)') }}>{{ $expTitle2 }}</span>
                    </h2>
                    <p {{ $vAttr('exp_desc', 'คำอธิบายโซนประสบการณ์') }} class="text-[15px] text-muted leading-relaxed mt-6 max-w-md">
                        {{ $expDesc }}
                    </p>
                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <span class="inline-block" {{ $vAttr('btn_exp_articles', 'ปุ่มโซนประสบการณ์: อ่านเรื่องราว') }}>
                            <x-landing.button :href="route('landing.articles')" variant="dark">{{ $btnExpArticles }}</x-landing.button>
                        </span>
                        <a
                            href="{{ route('landing.gallery') }}"
                            {{ $vAttr('btn_exp_gallery', 'ลิงก์โซนประสบการณ์: ชมแกลเลอรีทั้งหมด') }}
                            class="text-xs uppercase tracking-[0.15em] text-bronze hover:text-espresso underline underline-offset-4 transition-colors"
                        >
                            {{ $btnExpGallery }}
                        </a>
                    </div>
                </div>

                <ul class="md:col-span-4 md:border-l border-espresso/15 md:pl-8 grid grid-cols-2 md:grid-cols-1 gap-x-6 gap-y-7" data-reveal="right" data-delay="2">
                    @foreach($experiences as $item)
                        <li {{ $vAttr($item['key'], 'รายการประสบการณ์ '.($loop->index + 1)) }} class="feature-item flex items-center gap-4 text-espresso">
                            <x-icon :name="$item['icon']" class="ambient-float ambient-float-delay-{{ $loop->index }} w-7 h-7 shrink-0" stroke="1" />
                            <span class="text-sm">{{ $item['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- 5) Dark Band: Dine. Relax. Indulge. --}}
    <section id="dining" class="bg-espresso-deep text-ivory py-14 sm:py-16 lg:py-20 scroll-mt-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 grid lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-3" data-reveal="left">
                <h2 {{ $vAttr('dining_title', 'หัวข้อโซนห้องอาหาร') }} class="font-display font-normal text-[2.4rem] sm:text-5xl lg:text-[2.9rem] leading-[1.05]">{{ $diningTitle }}</h2>
                <p {{ $vAttr('dining_desc', 'คำอธิบายโซนห้องอาหาร') }} class="text-[15px] text-ivory/70 leading-relaxed mt-4">
                    {{ $diningDesc }}
                </p>
                <span class="inline-block mt-7" {{ $vAttr('btn_dining_gallery', 'ปุ่มโซนห้องอาหาร: ชมบรรยากาศ') }}>
                    <x-landing.button :href="route('landing.gallery', ['category' => 'dining-relax'])" variant="gold-outline">{{ $btnDiningGallery }}</x-landing.button>
                </span>
            </div>

            <div class="lg:col-span-9 grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                @foreach($diningTiles as $idx => $tile)
                    <a href="{{ route('landing.gallery', ['category' => 'dining-relax']) }}" {{ $vAttr($tile['key'], $tile['label']) }} data-reveal="scale" data-delay="{{ $idx + 1 }}" class="card-luxury group relative block aspect-square md:aspect-[5/6] rounded-lg overflow-hidden bg-espresso border border-ivory/10">
                        <img src="{{ $tile['image'] }}" alt="{{ $tile['alt'] }}" width="864" height="1152" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6) CTA Banner (ล็อกกรอบภาพไม่ให้ยืดแตกบนจอ Ultrawide) --}}
    <section class="relative isolate overflow-hidden bg-espresso-deep text-ivory">
        <div class="absolute inset-0 -z-10 pointer-events-none bg-espresso-deep">
            <div class="hero-media-stage">
                <div data-parallax="0.14" class="parallax-media-hero absolute -top-7 -bottom-7 inset-x-0">
                    <img src="{{ $ctaImage }}" alt="" width="1344" height="576" loading="lazy" class="w-full h-full object-cover">
                </div>
            </div>
        </div>
        <div class="absolute inset-0 -z-10 bg-espresso-deep/50" aria-hidden="true"></div>

        <div class="max-w-4xl mx-auto px-4 py-16 sm:py-20 lg:py-24 text-center" data-reveal>
            @if ($visualEdit)
                <button
                    type="button"
                    {{ $vAttr('cta_image', 'ภาพพื้นหลังแบนเนอร์ท้ายหน้าแรก') }}
                    class="mb-5 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/95 text-[#241D18] border border-[#C8A47E] shadow-[0_8px_24px_rgba(0,0,0,0.35)] hover:bg-[#FAF7F2] text-xs font-semibold transition-all"
                >
                    <span>✎ เปลี่ยนภาพพื้นหลังแบนเนอร์</span>
                </button>
            @endif
            <h2 {{ $vAttr('cta_title', 'ข้อความแบนเนอร์ท้ายหน้าแรก') }} class="font-display font-normal text-3xl sm:text-4xl lg:text-5xl leading-tight">{{ $ctaTitle }}</h2>
            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3.5">
                <span class="inline-block" {{ $vAttr('btn_book_line', 'ปุ่มจองห้องพักผ่าน LINE') }}>
                    <x-landing.button :href="$lineUrl" variant="gold-line" :external="true" class="!px-7">
                        <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                        {{ $btnBookLine }}
                    </x-landing.button>
                </span>
                @if($phone)
                    <span class="inline-block" {{ $vAttr('contact_phone', 'เบอร์โทรติดต่อ') }}>
                        <x-landing.button :href="null" variant="gold-outline" :arrow="false">
                            <x-icon name="phone" class="w-4 h-4 text-bronze-light" stroke="1.5" />
                            <span>{{ __('landing.cta_banner.call', ['phone' => $phone]) }}</span>
                        </x-landing.button>
                    </span>
                @endif
            </div>
        </div>
    </section>
@endsection
