@extends('layouts.landing', [
    'metaTitle' => __('landing.pages.rooms_title') . ' | ' . ($settings['hotel_name'] ?? 'Aurelia Cove'),
    'metaDescription' => __('landing.pages.rooms_subtitle'),
    'metaImage' => '/images/rooms/serenity-ocean-suite/SOS1.jpg',
])

@section('content')
    @php
        $lineUrl = $settings['line_oa_url'] ?? '#';
    @endphp

    <x-landing.page-hero
        :eyebrow="$settings['rooms_page_eyebrow'] ?? 'Rooms & Suites'"
        :title="$settings['rooms_page_title'] ?? __('landing.pages.rooms_title')"
        :subtitle="$settings['rooms_page_subtitle'] ?? __('landing.pages.rooms_subtitle')"
        eyebrow-key="rooms_page_eyebrow"
        title-key="rooms_page_title"
        subtitle-key="rooms_page_subtitle"
        image-key="rooms_page_image"
        :image="$settings['rooms_page_image'] ?? '/images/hero/hero.jpg'"
    />

    {{-- รายการห้องพัก --}}
    <section id="rooms-list" class="bg-cream py-14 sm:py-18 lg:py-20 scroll-mt-4">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
            @if(!empty($activeGuests))
                <div data-reveal class="mb-8 flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-espresso/10 text-sm text-muted">
                    <p>
                        {{ __('landing.pages.found_rooms') }} <strong class="text-espresso">{{ $rooms->count() }}</strong> {{ __('landing.pages.found_unit') }}
                        · {{ __('landing.rooms_section.guests_short', ['count' => $activeGuests]) }}+
                    </p>
                    <a href="{{ route('landing.rooms') }}" class="text-bronze hover:text-espresso underline underline-offset-4 transition-colors">
                        {{ __('landing.pages.clear_filter') }}
                    </a>
                </div>
            @endif

            @if($rooms->isEmpty())
                <div data-reveal class="bg-ivory border border-espresso/10 rounded-xl p-12 text-center">
                    <p class="font-display text-3xl text-espresso">{{ __('landing.pages.rooms_empty_title') }}</p>
                    <p class="text-sm text-muted mt-2">{{ __('landing.pages.rooms_empty_desc') }}</p>
                    <x-landing.button :href="route('landing.rooms')" variant="dark" class="mt-6">
                        {{ __('landing.pages.rooms_show_all') }}
                    </x-landing.button>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($rooms as $idx => $room)
                        <x-landing.room-card
                            :room="$room"
                            :line-url="$lineUrl"
                            data-reveal
                            data-delay="{{ ($idx % 3) + 1 }}"
                        />
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
