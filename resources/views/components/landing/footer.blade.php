@props([
    'settings' => [],
])

@php
    $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
    $phone = $settings['contact_phone'] ?? '';
    $lineUrl = $settings['line_oa_url'] ?? '#';
    $socials = array_filter([
        'instagram' => $settings['social_instagram'] ?? null,
        'facebook' => $settings['social_facebook'] ?? null,
        'youtube' => $settings['social_youtube'] ?? null,
        'line' => $lineUrl !== '#' ? $lineUrl : null,
    ]);
@endphp

<footer class="bg-espresso-deep text-ivory/80" style="padding-bottom: env(safe-area-inset-bottom);">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
        <div class="py-8 lg:py-10 flex flex-col lg:flex-row items-center justify-between gap-5 lg:gap-7 border-b border-ivory/15">
            <a href="{{ route('landing.home') }}" class="font-display text-3xl leading-none text-ivory">{{ $hotelName }}</a>

            <nav aria-label="เมนูส่วนท้าย" class="flex flex-wrap justify-center gap-x-6 sm:gap-x-9 gap-y-2.5 text-[13px] tracking-wide">
                <a href="{{ route('landing.home') }}" class="hover:text-white transition-colors">{{ __('landing.nav.home') }}</a>
                <a href="{{ route('landing.rooms') }}" class="hover:text-white transition-colors">{{ __('landing.nav.rooms') }}</a>
                <a href="{{ route('landing.articles') }}" class="hover:text-white transition-colors">{{ __('landing.nav.articles') }}</a>
                <a href="{{ route('landing.gallery') }}" class="hover:text-white transition-colors">{{ __('landing.nav.experiences') }}</a>
                <a href="{{ route('landing.contact') }}" class="hover:text-white transition-colors">{{ __('landing.nav.about') }}</a>
            </nav>

            <div class="flex items-center gap-2">
                @foreach($socials as $network => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" aria-label="{{ ucfirst($network) }} {{ $hotelName }}" class="inline-flex items-center justify-center w-11 h-11 rounded-full text-ivory/80 hover:text-bronze-light hover:bg-ivory/5 transition-colors">
                        <x-icon :name="$network" class="w-[19px] h-[19px]" stroke="1.4" />
                    </a>
                @endforeach
            </div>
        </div>

        <div class="py-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-center sm:text-left text-xs text-ivory/55">
            <div class="flex flex-col sm:flex-row items-center gap-2 sm:gap-0">
                <p>© {{ date('Y') }} {{ $hotelName }}. All rights reserved.</p>
                @if($phone)
                    <span class="hidden sm:inline mx-2" aria-hidden="true">·</span>
                    <span
                        class="inline-flex items-center gap-1.5 whitespace-nowrap px-3.5 py-1.5 sm:px-0 sm:py-0 rounded-full sm:rounded-none border border-bronze-light/40 sm:border-0 text-ivory/85 tabular-nums cursor-default select-none"
                    >
                        <x-icon name="phone" class="w-3.5 h-3.5 sm:hidden text-bronze-light" stroke="1.5" />
                        <span>{{ __('landing.footer.call', ['phone' => $phone]) }}</span>
                    </span>
                @endif
            </div>
            <p class="font-display italic text-base text-ivory/75">{{ __('landing.footer.tagline') }}</p>
        </div>
    </div>
</footer>
