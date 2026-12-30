@extends('layouts.landing', [
    'metaTitle' => $room->localizedName() . ' | ' . ($settings['hotel_name'] ?? 'Aurelia Cove'),
    'metaDescription' => $room->localizedSubtitle() ?: $room->localizedName(),
    'metaImage' => $room->image_url ?: '/images/rooms/warm-sand-deluxe/WSD1.jpg',
])

@section('content')
    @php
        $lineUrl = $settings['line_oa_url'] ?? '#';
        $phone = $settings['contact_phone'] ?? 'xxx-xxx-xxxx';
        $roomName = $room->localizedName();
        $roomSubtitle = $room->localizedSubtitle();
        $roomDescription = $room->localizedDescription();
        $roomBedType = $room->localizedBedType();
        $roomAmenities = $room->localizedAmenities();
        $photos = $room->galleryPhotos();
        if (empty($photos)) {
            $photos = ['/images/rooms/warm-sand-deluxe/WSD1.jpg'];
        }
    @endphp

    <x-landing.page-hero
        :eyebrow="$roomBedType . ($room->size_sqm ? ' · ' . $room->size_sqm . ' ' . __('landing.rooms_section.sqm') : '')"
        :title="$roomName"
        :subtitle="$roomSubtitle"
        :image="$photos[0]"
        :back-url="route('landing.rooms')"
        :back-label="__('landing.pages.back_rooms')"
    />

    <section
        class="bg-cream py-14 sm:py-18 lg:py-20"
        x-data="{
            photos: @js($photos),
            active: 0,
            lightboxOpen: false,
            select(idx) {
                this.active = (idx + this.photos.length) % this.photos.length;
            },
            openLightbox() {
                this.lightboxOpen = true;
                document.body.style.overflow = 'hidden';
            },
            closeLightbox() {
                this.lightboxOpen = false;
                document.body.style.overflow = '';
            },
        }"
        @keydown.escape.window="if (lightboxOpen) closeLightbox()"
        @keydown.arrow-right.window="if (lightboxOpen) select(active + 1)"
        @keydown.arrow-left.window="if (lightboxOpen) select(active - 1)"
    >
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 lg:items-stretch">
            {{-- คอลัมน์ซ้าย: ภาพหลักขนาดใหญ่ของห้อง (ยืดสูงเท่าคอลัมน์ขวาบน Desktop) --}}
            <div data-reveal="left" class="lg:col-span-6 flex">
                <div class="group relative w-full aspect-[4/5] lg:aspect-auto lg:h-full lg:min-h-[540px] rounded-xl overflow-hidden border border-espresso/10 bg-espresso shadow-md">
                    <button
                        type="button"
                        @click="openLightbox()"
                        class="block w-full h-full text-left focus:outline-none"
                        aria-label="{{ $room->name }}"
                    >
                        <img
                            :src="photos[active]"
                            src="{{ $photos[0] }}"
                            alt="{{ $room->name }}"
                            width="864"
                            height="1080"
                            class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.02]"
                        >
                    </button>

                    @if(count($photos) > 1)
                        <span
                            class="absolute top-3.5 right-3.5 rounded-full bg-espresso-deep/80 backdrop-blur-sm border border-bronze-light/40 px-3 py-1 text-xs text-ivory tabular-nums pointer-events-none"
                            style="font-family: var(--font-sans);"
                            x-text="`${active + 1} / ${photos.length}`"
                        >1 / {{ count($photos) }}</span>

                        <button
                            type="button"
                            @click.stop="select(active - 1)"
                            aria-label="{{ __('landing.gallery.prev') }}"
                            class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-espresso-deep/75 backdrop-blur-sm border border-bronze-light/40 text-ivory flex items-center justify-center opacity-90 sm:opacity-0 sm:group-hover:opacity-100 hover:bg-bronze hover:border-bronze transition-all"
                        >
                            <x-icon name="arrow-left" class="w-4 h-4" stroke="1.5" />
                        </button>
                        <button
                            type="button"
                            @click.stop="select(active + 1)"
                            aria-label="{{ __('landing.gallery.next') }}"
                            class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-espresso-deep/75 backdrop-blur-sm border border-bronze-light/40 text-ivory flex items-center justify-center opacity-90 sm:opacity-0 sm:group-hover:opacity-100 hover:bg-bronze hover:border-bronze transition-all"
                        >
                            <x-icon name="arrow-right" class="w-4 h-4" stroke="1.5" />
                        </button>
                    @endif
                </div>
            </div>

            {{-- คอลัมน์ขวา: การ์ดรายละเอียดห้อง + การ์ดแกลเลอรีภาพห้อง (สูงสุด 5 รูป) ด้านล่าง --}}
            <div data-reveal="right" data-delay="1" class="lg:col-span-6 flex flex-col gap-5">
                <div class="bg-ivory border border-espresso/10 rounded-xl p-6 sm:p-8 lg:p-10 shadow-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-4 pb-6 border-b border-espresso/10">
                        <div>
                            <p class="text-[11px] uppercase tracking-[0.2em] text-bronze">{{ __('landing.pages.rate_per_night') }}</p>
                            <div class="mt-1.5">
                                <x-landing.price
                                    :price="$room->price_per_night"
                                    :original-price="$room->compare_at_price"
                                    :suffix="__('landing.rooms_section.per_night')"
                                    size="lg"
                                />
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-3 text-xs text-muted">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-cream text-espresso border border-bronze-light/30">
                                <x-icon name="user" class="w-4 h-4 text-bronze" stroke="1.3" />
                                {{ __('landing.rooms_section.max_guests', ['count' => $room->max_guests]) }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-cream text-espresso border border-bronze-light/30">
                                <x-icon name="bed" class="w-4 h-4 text-bronze" stroke="1.3" />
                                {{ $roomBedType }}
                            </span>
                            @if($room->size_sqm)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-cream text-espresso border border-bronze-light/30">
                                    <x-icon name="expand" class="w-4 h-4 text-bronze" stroke="1.3" />
                                    {{ $room->size_sqm }} {{ __('landing.rooms_section.sqm') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @if($roomDescription)
                        <p class="text-[15px] text-muted mt-6 leading-relaxed">{{ $roomDescription }}</p>
                    @endif

                    @if(!empty($roomAmenities))
                        <div class="mt-7">
                            <h2 class="text-[11px] uppercase tracking-[0.2em] text-espresso mb-4">{{ __('landing.pages.amenities') }}</h2>
                            <ul class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-espresso">
                                @foreach($roomAmenities as $amenity)
                                    <li class="feature-item flex items-center gap-2.5">
                                        <x-icon name="check" class="w-4 h-4 text-bronze shrink-0" stroke="1.6" />
                                        <span>{{ $amenity }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-9 pt-6 border-t border-espresso/10 flex flex-col sm:flex-row gap-3">
                        <x-landing.button :href="$lineUrl" variant="gold-line" :external="true" class="flex-1 whitespace-nowrap">
                            <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                            {{ __('landing.pages.book_this_room') }}
                        </x-landing.button>
                        <x-landing.button :href="null" variant="gold-outline-light" :arrow="false">
                            <x-icon name="phone" class="w-4 h-4" stroke="1.5" />
                            <span>{{ __('landing.hero.call', ['phone' => $phone]) }}</span>
                        </x-landing.button>
                    </div>
                </div>

                {{-- การ์ดภาพมุมมองภายในห้อง (รองรับสูงสุด 5 รูป/ห้อง) --}}
                @if(count($photos) > 1)
                    <div class="bg-ivory border border-espresso/10 rounded-xl p-5 sm:p-6 shadow-sm">
                        <div class="flex items-center justify-between gap-3 mb-3.5">
                            <div>
                                <h2 class="text-[11px] uppercase tracking-[0.2em] text-bronze">{{ __('landing.pages.room_gallery') }}</h2>
                                <p class="text-xs text-muted mt-0.5">{{ __('landing.pages.room_gallery_hint') }}</p>
                            </div>
                            <span
                                class="text-xs text-muted tabular-nums shrink-0"
                                style="font-family: var(--font-sans);"
                                x-text="`${active + 1} / ${photos.length}`"
                            >1 / {{ count($photos) }}</span>
                        </div>

                        <div class="grid grid-cols-5 gap-2 sm:gap-3">
                            @foreach($photos as $idx => $photo)
                                <button
                                    type="button"
                                    @click="select({{ $idx }})"
                                    :aria-current="active === {{ $idx }} ? 'true' : 'false'"
                                    aria-label="{{ $room->name }} {{ $idx + 1 }}"
                                    :class="active === {{ $idx }}
                                        ? 'ring-2 ring-bronze ring-offset-2 ring-offset-ivory opacity-100'
                                        : 'opacity-70 hover:opacity-100 border border-espresso/10'"
                                    class="relative aspect-square rounded-lg overflow-hidden bg-espresso transition-all duration-200 focus:outline-none"
                                >
                                    <img
                                        src="{{ $photo }}"
                                        alt="{{ $room->name }} - {{ $idx + 1 }}"
                                        loading="lazy"
                                        class="w-full h-full object-cover"
                                    >
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Lightbox ขยายภาพห้องพักเต็มจอ --}}
        <div
            x-show="lightboxOpen"
            x-cloak
            x-transition.opacity.duration.200ms
            @click.self="closeLightbox()"
            class="fixed inset-0 z-50 bg-espresso-deep/85 backdrop-blur-sm flex items-center justify-center p-4 sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-label="{{ $room->name }}"
        >
            <div class="relative w-full max-w-4xl bg-ivory rounded-2xl overflow-hidden shadow-2xl border border-bronze-light/30 flex flex-col max-h-[90dvh]">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-espresso/10 bg-white">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="font-display text-lg text-espresso truncate">{{ $room->name }}</span>
                        <span
                            class="rounded-full bg-cream border border-bronze-light/40 px-2.5 py-0.5 text-[11px] text-bronze tabular-nums shrink-0"
                            style="font-family: var(--font-sans);"
                            x-text="`${active + 1} / ${photos.length}`"
                        ></span>
                    </div>
                    <button
                        type="button"
                        @click="closeLightbox()"
                        aria-label="{{ __('landing.gallery.close') }}"
                        class="w-9 h-9 rounded-full border border-espresso/15 text-espresso hover:bg-espresso hover:text-ivory flex items-center justify-center transition-colors shrink-0"
                    >
                        <x-icon name="close" class="w-4 h-4" stroke="1.6" />
                    </button>
                </div>

                <div class="relative bg-[#F8F4EE] flex-1 min-h-[280px] flex items-center justify-center overflow-hidden p-3 sm:p-5">
                    <img
                        :src="photos[active]"
                        alt="{{ $room->name }}"
                        class="max-h-[62dvh] w-auto max-w-full rounded-lg object-contain shadow-sm"
                    >

                    @if(count($photos) > 1)
                        <button
                            type="button"
                            @click="select(active - 1)"
                            aria-label="{{ __('landing.gallery.prev') }}"
                            class="absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 border border-espresso/15 text-espresso hover:bg-espresso hover:text-ivory flex items-center justify-center shadow transition-colors"
                        >
                            <x-icon name="arrow-left" class="w-4 h-4" stroke="1.5" />
                        </button>
                        <button
                            type="button"
                            @click="select(active + 1)"
                            aria-label="{{ __('landing.gallery.next') }}"
                            class="absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 border border-espresso/15 text-espresso hover:bg-espresso hover:text-ivory flex items-center justify-center shadow transition-colors"
                        >
                            <x-icon name="arrow-right" class="w-4 h-4" stroke="1.5" />
                        </button>
                    @endif
                </div>

                @if(count($photos) > 1)
                    <div class="px-5 py-3 bg-white border-t border-espresso/10 flex items-center justify-center gap-2.5 overflow-x-auto">
                        @foreach($photos as $idx => $photo)
                            <button
                                type="button"
                                @click="select({{ $idx }})"
                                :class="active === {{ $idx }} ? 'ring-2 ring-bronze opacity-100' : 'opacity-60 hover:opacity-100'"
                                class="w-14 h-14 rounded-lg overflow-hidden shrink-0 bg-espresso transition-all"
                            >
                                <img src="{{ $photo }}" alt="{{ $room->name }} {{ $idx + 1 }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
