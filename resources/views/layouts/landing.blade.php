@php
    $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
    $normalizedPath = request()->path() === '/' ? '/' : '/'.ltrim(request()->path(), '/');
    $seoOverride = \App\Models\SeoPage::findByNormalizedPath($normalizedPath);

    $title = filled($seoOverride?->meta_title)
        ? $seoOverride->meta_title
        : ($metaTitle ?? ($settings['seo_meta_title'] ?? $hotelName));
    $description = filled($seoOverride?->meta_description)
        ? $seoOverride->meta_description
        : ($metaDescription ?? ($settings['seo_meta_description'] ?? ''));
    $ogImage = asset(
        filled($seoOverride?->og_image)
            ? $seoOverride->og_image
            : ($metaImage ?? ($settings['hero_image'] ?? '/images/hero/hero.jpg'))
    );
    $robots = ($seoOverride && ! $seoOverride->is_indexable) ? 'noindex, nofollow' : 'index, follow';
    $floatingLineUrl = $settings['line_oa_url'] ?? '#';
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#17120F">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <x-landing.seo-meta :title="$title" :description="$description" :image="$ogImage" :robots="$robots" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Lora:wght@400;500&family=Noto+Sans+Thai:wght@400;500;600&family=Noto+Serif+Thai:wght@400;500;600&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Lora:wght@400;500&family=Noto+Sans+Thai:wght@400;500;600&family=Noto+Serif+Thai:wght@400;500;600&display=swap" rel="stylesheet">
    </noscript>

    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-body antialiased flex flex-col">
    <div class="scroll-progress-bar" data-scroll-progress aria-hidden="true"></div>
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-ivory focus:text-espresso focus:px-4 focus:py-2 focus:rounded-md">{{ __('landing.skip_to_content') }}</a>

    <x-navbar :settings="$settings ?? []" :solid-nav="$solidNav ?? false" />

    <main id="main" class="flex-1 page-smooth-enter">
        @yield('content')
    </main>

    <x-landing.footer :settings="$settings ?? []" />

    {{-- Floating LINE CTA --}}
    @if($floatingLineUrl !== '#')
        <div
            class="fixed right-4 sm:right-6 z-40"
            style="bottom: max(1.25rem, env(safe-area-inset-bottom));"
        >
            <a
                href="{{ $floatingLineUrl }}"
                target="_blank"
                rel="noopener noreferrer"
                aria-label="{{ __('landing.nav.book_line') }}"
                class="group relative inline-flex items-center justify-center gap-0 hover:gap-2.5 rounded-full bg-[#229F53] hover:bg-[#1B8544] border border-white/40 text-white p-3 sm:p-3.5 shadow-md hover:-translate-y-0.5 transition-all duration-300"
            >
                <x-icon name="line" class="w-6 h-6 sm:w-7 sm:h-7 text-white shrink-0" stroke="1.75" />
                <span class="hidden sm:inline-block max-w-0 overflow-hidden whitespace-nowrap text-xs font-medium tracking-wide opacity-0 group-hover:max-w-[10rem] group-hover:opacity-100 transition-all duration-300">
                    {{ __('landing.nav.book_line') }}
                </span>
            </a>
        </div>
    @endif

    <x-landing.visual-edit-bridge />
</body>
</html>
