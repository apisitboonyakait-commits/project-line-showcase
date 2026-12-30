{{-- Line icon set (stroke) ตาม Reference: เส้นบาง โทนเดียว สืบทอดสีจาก currentColor --}}
@props(['name', 'stroke' => '1.25'])

<svg {{ $attributes->merge(['class' => 'w-6 h-6']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('arrow-right')
            <path d="M4 12h16M14 6l6 6-6 6"/>
            @break
        @case('arrow-left')
            <path d="M20 12H4M10 6l-6 6 6 6"/>
            @break
        @case('chevron-down')
            <path d="M6 9l6 6 6-6"/>
            @break
        @case('calendar')
            <rect x="3.5" y="5" width="17" height="15.5" rx="1.5"/>
            <path d="M3.5 9.5h17M8 3v4M16 3v4M7.5 13h2M11 13h2M14.5 13h2M7.5 16.5h2M11 16.5h2"/>
            @break
        @case('user')
            <circle cx="12" cy="8" r="3.75"/>
            <path d="M4.5 20.5c.8-3.8 3.9-6 7.5-6s6.7 2.2 7.5 6"/>
            @break
        @case('palm')
            <path d="M12.5 21c.4-4 .2-8-1-11.5"/>
            <path d="M11.5 9.5C10 7 7.2 6 4 6.8c2.4.4 4.5 1.6 5.6 3.3"/>
            <path d="M11.5 9.5c1.6-2.6 4.6-3.6 7.8-2.6-2.5.3-4.7 1.5-5.9 3.2"/>
            <path d="M11.5 9.5C11 6.6 8.8 4.4 6 3.6c1.8 1.3 3.2 3.2 3.8 5.4"/>
            <path d="M11.5 9.5c.8-2.8 3.2-4.8 6-5.3-1.9 1.1-3.4 2.9-4.2 5"/>
            <path d="M11.5 9.5c-2.6.3-4.6 2.1-5.5 4.6M11.5 9.5c2.5.5 4.4 2.4 5 4.9M7 21h10"/>
            @break
        @case('diamond')
            <path d="M6.5 4h11L21 9l-9 11L3 9z"/>
            <path d="M3 9h18M9.5 4 8 9l4 11 4-11-1.5-5"/>
            @break
        @case('cloche')
            <path d="M4.5 17.5a7.5 7.5 0 0 1 15 0M3 17.5h18M12 10V8.5M10.5 8.5h3M2.5 20h19"/>
            @break
        @case('plane')
            <path d="M21 12c0 .8-.8 1.2-1.8 1.2H14l-4.2 6.8H7.8l2.4-6.8H6.2l-1.6 2.2H3l.9-3.4L3 8.6h1.6l1.6 2.2h4L7.8 4h2L14 10.8h5.2c1 0 1.8.4 1.8 1.2z"/>
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4"/>
            @break
        @case('lotus')
            <path d="M12 18.5c-2.2-1.6-3.3-3.8-3.3-6.3S9.8 7.6 12 5.5c2.2 2.1 3.3 4.2 3.3 6.7s-1.1 4.7-3.3 6.3z"/>
            <path d="M12 18.5c-3.8.2-6.8-1.5-8.5-5 2.3-.6 4.4-.3 6 .7M12 18.5c3.8.2 6.8-1.5 8.5-5-2.3-.6-4.4-.3-6 .7M4 20.5h16"/>
            @break
        @case('bed')
            <path d="M3 18V7M3 14h18v4M21 14v-2.5A2.5 2.5 0 0 0 18.5 9H11v5"/>
            <circle cx="7" cy="11" r="1.8"/>
            @break
        @case('expand')
            <path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>
            @break
        @case('check')
            <path d="M5 12.5l4.5 4.5L19 7.5"/>
            @break
        @case('tag')
            <path d="M3.5 12.5v-8a1 1 0 0 1 1-1h8l8 8-9 9z"/>
            <circle cx="8" cy="8" r="1.3"/>
            @break
        @case('clock')
            <circle cx="12" cy="12" r="8.5"/>
            <path d="M12 7.5v5l3.2 2"/>
            @break
        @case('sparkles')
            <path d="M12 3l1.6 4.9L18.5 9.5l-4.9 1.6L12 16l-1.6-4.9L5.5 9.5l4.9-1.6z"/>
            <path d="M18.5 15.5l.7 2 2 .7-2 .7-.7 2-.7-2-2-.7 2-.7z"/>
            @break
        @case('phone')
            <path d="M5 4h3.2l1.6 4-2 1.3a11 11 0 0 0 5 5l1.3-2 4 1.6V17a2 2 0 0 1-2 2A15 15 0 0 1 3 6a2 2 0 0 1 2-2z"/>
            @break
        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="1.5"/>
            <path d="M3.5 6l8.5 7 8.5-7"/>
            @break
        @case('map-pin')
            <path d="M12 21s-6.5-6-6.5-11a6.5 6.5 0 0 1 13 0c0 5-6.5 11-6.5 11z"/>
            <circle cx="12" cy="10" r="2.3"/>
            @break
        @case('line')
            <path d="M12 4C6.8 4 3 7.2 3 11.1c0 3.4 2.9 6.2 6.9 6.9.5.1.6.4.5.9l-.2 1.3c0 .3.3.6.6.4 2.6-1.5 6.5-4 8.3-6.3 1.2-1.3 1.9-2.4 1.9-3.6C21 7.2 17.2 4 12 4z"/>
            <path d="M7.5 9.5v3h1.8M10.8 9.5v3M12.8 12.5v-3l2.2 3v-3M17.5 9.5h-1.6v3h1.6M15.9 11h1.4"/>
            @break
        @case('instagram')
            <rect x="3.5" y="3.5" width="17" height="17" rx="4.5"/>
            <circle cx="12" cy="12" r="4"/>
            <circle cx="17" cy="7" r=".6" fill="currentColor"/>
            @break
        @case('facebook')
            <path d="M14 8.5h2.5V5H14c-2.2 0-3.5 1.5-3.5 3.7V11H8v3.5h2.5V21H14v-6.5h2.5L17 11h-3V9.2c0-.4.3-.7.7-.7z"/>
            @break
        @case('youtube')
            <rect x="2.5" y="5.5" width="19" height="13" rx="3.5"/>
            <path d="M10 9.2v5.6l5-2.8z"/>
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16"/>
            @break
        @case('close')
            <path d="M6 6l12 12M18 6 6 18"/>
            @break
        @case('dashboard')
            <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/>
            <rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/>
            <rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/>
            <rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>
            @break
        @case('chart')
            <path d="M4 19.5h16M7.5 16v-5M12 16V8M16.5 16v-3"/>
            @break
        @case('article')
            <path d="M6 3.5h8.5L19 8v12.5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1v-16a1 1 0 0 1 1-1z"/>
            <path d="M14 3.5V8h5M8.5 12h7M8.5 15.5h5"/>
            @break
        @case('gallery')
            <rect x="3.5" y="4.5" width="17" height="15" rx="1.8"/>
            <circle cx="9" cy="9.5" r="1.4"/>
            <path d="m20.5 15.5-4.5-4.5-6.5 6.5"/>
            @break
        @case('bell')
            <path d="M18 15.5V10a6 6 0 1 0-12 0v5.5L4.5 17.5h15L18 15.5z"/>
            <path d="M9.8 19.5a2.2 2.2 0 0 0 4.4 0"/>
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3"/>
            <path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.2a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.2a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3h.1a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.2a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8v.1a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.2a1.6 1.6 0 0 0-1.4 1z"/>
            @break
        @case('search')
            <circle cx="11" cy="11" r="6.5"/>
            <path d="m20 20-4.2-4.2"/>
            @break
        @case('logout')
            <path d="M9 20H5.5A1.5 1.5 0 0 1 4 18.5v-13A1.5 1.5 0 0 1 5.5 4H9"/>
            <path d="M15.5 16 20 12l-4.5-4M20 12H9.5"/>
            @break
        @case('panel-left')
            <rect x="3.5" y="4" width="17" height="16" rx="2"/>
            <path d="M9.5 4v16"/>
            @break
        @case('external')
            <path d="M14.5 4.5H19.5v5M10 14l9.5-9.5M18 13v5.5a1 1 0 0 1-1 1H6.5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1H12"/>
            @break
    @endswitch
</svg>
