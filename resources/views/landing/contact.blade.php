@extends('layouts.landing', [
    'metaTitle' => 'ติดต่อเรา | ' . ($settings['hotel_name'] ?? 'Aurelia Cove'),
    'metaDescription' => 'ช่องทางติดต่อโรงแรม เบอร์โทรศัพท์ อีเมล ที่ตั้ง และ LINE OA สำหรับจองห้องพัก',
    'metaImage' => '/images/banners/cta-banner.jpg',
])

@section('content')
    @php
        $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
        $phone = $settings['contact_phone'] ?? 'xxx-xxx-xxxx';
        $email = $settings['contact_email'] ?? 'stay@aureliacove.example';
        $address = $settings['contact_address'] ?? '';
        $lineUrl = $settings['line_oa_url'] ?? '#';
    @endphp

    <x-landing.page-hero
        :eyebrow="$settings['contact_page_eyebrow'] ?? 'Contact & Location'"
        :title="$settings['contact_page_title'] ?? __('landing.pages.contact_title', ['hotel' => $hotelName])"
        :subtitle="$settings['contact_page_subtitle'] ?? __('landing.pages.contact_subtitle')"
        eyebrow-key="contact_page_eyebrow"
        title-key="contact_page_title"
        subtitle-key="contact_page_subtitle"
        image-key="contact_page_image"
        :image="$settings['contact_page_image'] ?? '/images/banners/cta-banner.jpg'"
    />

    <section class="bg-cream py-14 sm:py-18 lg:py-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-10 grid grid-cols-1 md:grid-cols-2 gap-6">
            <div data-reveal="left" class="card-luxury bg-ivory border border-espresso/10 rounded-xl p-7 sm:p-8 space-y-6">
                <div class="flex items-start gap-4">
                    <span class="w-10 h-10 rounded-full bg-cream text-bronze border border-bronze-light/40 flex items-center justify-center shrink-0">
                        <x-icon name="phone" class="w-5 h-5" stroke="1.4" />
                    </span>
                    <div>
                        <p class="text-[11px] uppercase tracking-[0.18em] text-bronze">{{ __('landing.pages.phone_label') }}</p>
                        <div class="mt-2">
                            <x-landing.button :href="null" variant="gold-outline-light" :arrow="false" class="!min-h-[40px]">
                                <x-icon name="phone" class="w-4 h-4" stroke="1.5" />
                                <span>{{ $phone }}</span>
                            </x-landing.button>
                        </div>
                    </div>
                </div>

                <div class="flex items-start gap-4">
                    <span class="w-10 h-10 rounded-full bg-cream text-bronze border border-bronze-light/40 flex items-center justify-center shrink-0">
                        <x-icon name="mail" class="w-5 h-5" stroke="1.4" />
                    </span>
                    <div>
                        <p class="text-[11px] uppercase tracking-[0.18em] text-bronze">{{ __('landing.pages.email_label') }}</p>
                        <p class="text-base text-espresso mt-0.5">{{ $email }}</p>
                    </div>
                </div>

                @if($address)
                    <div class="flex items-start gap-4">
                        <span class="w-10 h-10 rounded-full bg-cream text-bronze border border-bronze-light/40 flex items-center justify-center shrink-0">
                            <x-icon name="map-pin" class="w-5 h-5" stroke="1.4" />
                        </span>
                        <div>
                            <p class="text-[11px] uppercase tracking-[0.18em] text-bronze">{{ __('landing.pages.address_label') }}</p>
                            <p class="text-sm text-muted mt-1 leading-relaxed">{{ $address }}</p>
                        </div>
                    </div>
                @endif
            </div>

            <div data-reveal="right" data-delay="1" class="card-luxury bg-espresso-deep text-ivory rounded-xl p-7 sm:p-8 flex flex-col justify-between gap-8 border border-bronze-light/20">
                <div>
                    <x-landing.eyebrow :dark="true">LINE Official Account</x-landing.eyebrow>
                    <h2 class="font-display font-normal text-3xl sm:text-4xl leading-tight mt-4">
                        {{ __('landing.pages.line_card_title') }}
                    </h2>
                    <p class="text-sm text-ivory/75 mt-3 leading-relaxed">
                        {{ __('landing.pages.line_card_desc') }}
                    </p>
                </div>
                <x-landing.button :href="$lineUrl" variant="gold-outline" :external="true" class="self-start">
                    <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                    {{ __('landing.pages.line_card_cta') }}
                </x-landing.button>
            </div>
        </div>
    </section>
@endsection
