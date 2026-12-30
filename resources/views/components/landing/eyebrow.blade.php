{{-- หัวข้อเล็กตัวพิมพ์ใหญ่ + เส้นต่อท้าย (ตาม Reference: "DISCOVER OUR DESTINATIONS ——") --}}
@props(['dark' => false])

<p {{ $attributes->merge(['class' => 'flex items-center gap-4 text-[11px] sm:text-xs uppercase tracking-[0.22em] ' . ($dark ? 'text-ivory/80' : 'text-espresso/80')]) }}>
    <span>{{ $slot }}</span>
    <span class="h-px w-12 sm:w-20 {{ $dark ? 'bg-ivory/40' : 'bg-espresso/30' }}" aria-hidden="true"></span>
</p>
