@props([
    'room',
    'lineUrl' => '#',
    'compact' => false,
])

@php
    $roomSlug = $room->localizedSlug();
    $roomName = $room->localizedName();
    $roomSubtitle = $room->localizedSubtitle();
    $roomBedType = $room->localizedBedType();
@endphp

@if($compact)
    {{-- โหมดการ์ดแนวตั้งบนหน้า Landing (ตาม Reference: ภาพเต็ม 4:5 + ราคา/ลดราคา + ชื่อและลูกศร) --}}
    <article {{ $attributes->merge(['class' => 'card-luxury group relative rounded-xl overflow-hidden bg-espresso aspect-[4/5] shadow-md border border-bronze-light/15']) }}>
        <a href="{{ route('landing.rooms.show', $roomSlug) }}" class="block w-full h-full">
            <img
                src="{{ $room->image_url ?: '/images/rooms/warm-sand-deluxe/WSD1.jpg' }}"
                alt="{{ $roomName }} - {{ $roomBedType }}"
                width="864"
                height="1080"
                loading="lazy"
                class="absolute inset-0 w-full h-full object-cover"
            >
            <div class="card-image-overlay absolute inset-0" aria-hidden="true"></div>

            <div class="absolute top-3.5 left-3.5 rounded-full bg-espresso-deep/80 backdrop-blur-sm px-3 py-1 border border-bronze-light/40">
                <x-landing.price
                    :price="$room->price_per_night"
                    :original-price="$room->compare_at_price"
                    :suffix="__('landing.rooms_section.per_night')"
                    :dark="true"
                    size="sm"
                />
            </div>

            <div class="absolute inset-x-4 bottom-4 flex items-end justify-between gap-3 text-ivory">
                <div class="min-w-0">
                    <p class="text-[11px] uppercase tracking-[0.16em] text-bronze-light">
                        {{ $roomBedType }} · {{ __('landing.rooms_section.guests_short', ['count' => $room->max_guests]) }}
                    </p>
                    <h3 class="font-display text-xl sm:text-2xl leading-tight text-ivory mt-1">
                        {{ $roomName }}
                    </h3>
                </div>
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full border border-bronze-light/60 shrink-0 group-hover:bg-bronze group-hover:border-bronze group-hover:translate-x-1 transition-all duration-300">
                    <x-icon name="arrow-right" class="w-4 h-4" stroke="1.5" />
                </span>
            </div>
        </a>
    </article>
@else
    {{-- โหมดการ์ดเต็มสำหรับหน้ารวมห้องพัก (/rooms) --}}
    <article {{ $attributes->merge(['class' => 'card-luxury group bg-ivory rounded-xl overflow-hidden border border-espresso/10 shadow-sm flex flex-col']) }}>
        <a href="{{ route('landing.rooms.show', $roomSlug) }}" class="relative block aspect-[4/3] overflow-hidden bg-espresso">
            <img
                src="{{ $room->image_url ?: '/images/rooms/warm-sand-deluxe/WSD1.jpg' }}"
                alt="{{ $roomName }} - {{ $roomBedType }}"
                width="864"
                height="1080"
                loading="lazy"
                class="w-full h-full object-cover"
            >
            <div class="card-image-overlay absolute inset-0" aria-hidden="true"></div>
            <div class="absolute bottom-3.5 left-3.5 right-3.5 flex items-end justify-between gap-2 text-ivory">
                @if($room->compare_at_price && (float) $room->compare_at_price > (float) $room->price_per_night)
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] uppercase tracking-[0.14em] bg-bronze text-ivory border border-bronze-light/40">
                        <x-icon name="tag" class="w-3 h-3" stroke="1.5" />
                        -{{ round((1 - ((float) $room->price_per_night / (float) $room->compare_at_price)) * 100) }}%
                    </span>
                @else
                    <span></span>
                @endif
                <span class="inline-flex items-center gap-1.5 text-xs bg-espresso-deep/75 px-2.5 py-1 rounded-full">
                    <x-icon name="user" class="w-3.5 h-3.5 text-bronze-light" stroke="1.4" />
                    {{ __('landing.rooms_section.max_guests', ['count' => $room->max_guests]) }}
                </span>
            </div>
        </a>

        <div class="p-6 flex-1 flex flex-col justify-between gap-5">
            <div>
                <p class="text-[11px] uppercase tracking-[0.18em] text-bronze">
                    {{ $roomBedType }} @if($room->size_sqm) · {{ $room->size_sqm }} {{ __('landing.rooms_section.sqm') }} @endif
                </p>
                <h3 class="font-display text-[1.75rem] leading-tight text-espresso mt-1.5">
                    <a href="{{ route('landing.rooms.show', $roomSlug) }}" class="hover:text-bronze transition-colors">
                        {{ $roomName }}
                    </a>
                </h3>
                @if($roomSubtitle)
                    <p class="text-sm text-muted mt-2 leading-relaxed line-clamp-2">{{ $roomSubtitle }}</p>
                @endif

                <div class="mt-4 pt-3 border-t border-espresso/10">
                    <x-landing.price
                        :price="$room->price_per_night"
                        :original-price="$room->compare_at_price"
                        :suffix="__('landing.rooms_section.per_night')"
                    />
                </div>
            </div>

            <div class="pt-3 border-t border-espresso/10 flex items-center justify-between gap-3">
                <a
                    href="{{ route('landing.rooms.show', $roomSlug) }}"
                    class="group/link inline-flex items-center gap-2 min-h-[44px] text-[13px] tracking-wide text-espresso hover:text-bronze transition-colors"
                >
                    <span>{{ __('landing.rooms_section.details') }}</span>
                    <x-icon name="arrow-right" class="w-4 h-4 group-hover/link:translate-x-1 transition-transform duration-300" stroke="1.5" />
                </a>
                <x-landing.button :href="$lineUrl" variant="gold-line" :external="true" :arrow="false" class="!min-h-[40px] !px-4 !text-xs">
                    <x-icon name="line" class="btn-gold-icon w-3.5 h-3.5 text-bronze-light" stroke="1.5" />
                    {{ __('landing.rooms_section.book_now') }}
                </x-landing.button>
            </div>
        </div>
    </article>
@endif
