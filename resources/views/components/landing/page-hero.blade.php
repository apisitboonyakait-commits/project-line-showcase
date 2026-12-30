{{-- Header ภาพพื้นหลังสำหรับหน้าย่อย (รองรับ Navbar โปร่งใส + Parallax + Ken Burns) --}}
@props([
    'eyebrow' => '',
    'title' => '',
    'subtitle' => null,
    'image' => '/images/banners/cta-banner.jpg',
    'backUrl' => null,
    'backLabel' => 'ย้อนกลับ',
    'eyebrowKey' => null,
    'titleKey' => null,
    'subtitleKey' => null,
    'imageKey' => null,
])

@php
    $visualEdit = request()->boolean('visual_edit') && auth('admin')->check();
@endphp

<section class="relative isolate overflow-hidden bg-espresso-deep text-ivory">
    <div data-parallax="0.24" class="parallax-media absolute inset-0 -z-10 pointer-events-none">
        <img
            src="{{ $image }}"
            alt=""
            width="1344"
            height="576"
            fetchpriority="high"
            class="hero-kenburns w-full h-full object-cover"
        >
    </div>
    <div class="page-hero-overlay absolute inset-0 -z-10" aria-hidden="true"></div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 pt-32 sm:pt-40 lg:pt-44 pb-12 sm:pb-16">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                @if(!empty($backUrl))
                    <a href="{{ $backUrl }}" class="hero-enter hero-enter-1 inline-flex items-center gap-2 text-[13px] text-ivory/80 hover:text-bronze-light transition-colors mb-5">
                        <x-icon name="arrow-left" class="w-4 h-4" stroke="1.5" />
                        {{ $backLabel }}
                    </a>
                @endif

                <div class="hero-enter hero-enter-1">
                    <span
                        @if ($visualEdit && $eyebrowKey) data-visual-key="{{ $eyebrowKey }}" data-visual-label="แท็กไลน์ส่วนหัวหน้านี้" @endif
                        class="inline-block"
                    >
                        <x-landing.eyebrow :dark="true">{{ $eyebrow }}</x-landing.eyebrow>
                    </span>
                </div>
                <h1
                    @if ($visualEdit && $titleKey) data-visual-key="{{ $titleKey }}" data-visual-label="หัวข้อหน้านี้" @endif
                    class="hero-enter hero-enter-2 font-display font-normal text-4xl sm:text-5xl lg:text-6xl leading-[1.05] mt-5 max-w-3xl"
                >{{ $title }}</h1>
                @if(!empty($subtitle))
                    <p
                        @if ($visualEdit && $subtitleKey) data-visual-key="{{ $subtitleKey }}" data-visual-label="คำอธิบายหน้านี้" @endif
                        class="hero-enter hero-enter-3 text-base sm:text-lg text-ivory/85 mt-4 max-w-2xl leading-relaxed"
                    >{{ $subtitle }}</p>
                @endif
            </div>

            @if ($visualEdit && $imageKey)
                <button
                    type="button"
                    data-visual-key="{{ $imageKey }}"
                    data-visual-label="ภาพปกส่วนหัวหน้านี้"
                    class="shrink-0 inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/95 text-[#241D18] border border-[#C8A47E] shadow-[0_8px_24px_rgba(0,0,0,0.35)] hover:bg-[#FAF7F2] text-xs font-semibold transition-all"
                >
                    <span>✎ เปลี่ยนภาพปกส่วนหัว</span>
                </button>
            @endif
        </div>
    </div>
</section>
