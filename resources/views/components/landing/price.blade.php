{{-- แสดงราคาแบบคลีน (ใช้ sans tabular-nums + บาท/THB แทนสัญลักษณ์ ฿ ในฟอนต์ Serif) พร้อมราคาก่อนลดขีดค่า --}}
@props([
    'price',
    'originalPrice' => null,
    'suffix' => null,
    'dark' => false,
    'size' => 'md',
])

@php
    $currency = app()->getLocale() === 'en' ? 'THB' : 'บาท';
    $hasDiscount = $originalPrice !== null && (float) $originalPrice > (float) $price;

    $priceSize = match ($size) {
        'sm' => 'text-xs font-semibold',
        'lg' => 'text-3xl sm:text-4xl font-semibold',
        default => 'text-xl font-semibold',
    };
    $origSize = match ($size) {
        'sm' => 'text-[11px]',
        'lg' => 'text-base',
        default => 'text-sm',
    };
    $mainColor = $dark ? 'text-ivory' : 'text-espresso';
    $strikeColor = $dark ? 'text-ivory/55' : 'text-muted/80';
    $unitColor = $dark ? 'text-ivory/75' : 'text-muted';
    $arrowColor = $dark ? 'text-bronze-light' : 'text-bronze';
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5 tabular-nums']) }} style="font-family: var(--font-sans);">
    @if($hasDiscount)
        <span class="{{ $origSize }} {{ $strikeColor }} line-through decoration-1">
            {{ number_format((float) $originalPrice) }}
        </span>
        <span class="{{ $origSize }} {{ $arrowColor }}" aria-hidden="true">→</span>
    @endif

    <span class="{{ $priceSize }} {{ $hasDiscount ? ($dark ? 'text-bronze-light' : 'text-bronze') : $mainColor }}">
        {{ number_format((float) $price) }}
    </span>

    <span class="text-xs font-medium {{ $unitColor }}">
        {{ $currency }}@if($suffix) <span class="font-normal">{{ $suffix }}</span>@endif
    </span>
</div>
