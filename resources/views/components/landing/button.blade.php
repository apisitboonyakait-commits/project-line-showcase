{{-- ปุ่มมาตรฐาน Landing: ข้อความ + ลูกศร + Luxury Hover Motion (รองรับกรอบทองสำหรับเบอร์โทรและ LINE) --}}
@props([
    'href' => '#',
    'variant' => 'dark',
    'external' => false,
    'arrow' => true,
])

@php
    $variants = [
        // ปุ่มสี่เหลี่ยมมุมมนเล็ก
        'dark' => 'rounded-md bg-espresso text-ivory hover:bg-bronze',
        'light' => 'rounded-md bg-ivory text-espresso hover:bg-white',
        'outline-light' => 'rounded-md border border-ivory/60 text-ivory hover:bg-ivory hover:text-espresso',
        'outline-dark' => 'rounded-md border border-espresso/30 text-espresso hover:bg-espresso hover:text-ivory',
        // ปุ่มแคปซูล (Pill)
        'pill-dark' => 'rounded-full bg-espresso text-ivory hover:bg-bronze',
        'pill-light' => 'rounded-full bg-ivory text-espresso hover:bg-white',
        'pill-outline-light' => 'rounded-full border border-ivory/70 text-ivory hover:bg-ivory hover:text-espresso',
        // ปุ่มกรอบสีทอง (สำหรับปุ่มเบอร์โทร & ปุ่ม LINE)
        'gold-outline' => 'rounded-full btn-gold-frame',
        'gold-outline-light' => 'rounded-full btn-gold-frame-light',
        'gold-line' => 'rounded-full btn-gold-solid',
    ];
@endphp

@if($href)
<a
    href="{{ $href }}"
    @if($external) target="_blank" rel="noopener noreferrer" @endif
    {{ $attributes->merge(['class' => 'btn-luxury inline-flex items-center justify-center gap-2.5 min-h-[44px] px-5 text-[13px] sm:text-sm tracking-wide ' . ($variants[$variant] ?? $variants['dark'])]) }}
>
    <span class="inline-flex items-center gap-2">{{ $slot }}</span>
    @if($arrow)
        <x-icon name="arrow-right" class="btn-arrow w-4 h-4 shrink-0" stroke="1.5" />
    @endif
</a>
@else
<span
    {{ $attributes->merge(['class' => 'inline-flex items-center justify-center gap-2.5 min-h-[44px] px-5 text-[13px] sm:text-sm tracking-wide cursor-default select-none ' . ($variants[$variant] ?? $variants['dark'])]) }}
>
    <span class="inline-flex items-center gap-2">{{ $slot }}</span>
    @if($arrow)
        <x-icon name="arrow-right" class="btn-arrow w-4 h-4 shrink-0" stroke="1.5" />
    @endif
</span>
@endif
