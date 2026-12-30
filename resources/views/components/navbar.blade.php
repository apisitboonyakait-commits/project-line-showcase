@props([
    'settings' => [],
    'solidNav' => false,
])

@php
    $visualEdit = request()->boolean('visual_edit') && auth('admin')->check();
    $vAttr = fn (string $key, string $label) => $visualEdit
        ? new \Illuminate\Support\HtmlString('data-visual-key="'.e($key).'" data-visual-label="'.e($label).'"')
        : '';

    $hotelName = $settings['hotel_name'] ?? 'Aurelia Cove';
    $lineUrl = $settings['line_oa_url'] ?? '#';
    $locale = app()->getLocale();
    $forceSolid = !empty($solidNav);
    $navHome = $settings['nav_home'] ?? __('landing.nav.home');
    $navRooms = $settings['nav_rooms'] ?? __('landing.nav.rooms');
    $navArticles = $settings['nav_articles'] ?? __('landing.nav.articles');
    $navGallery = $settings['nav_gallery'] ?? __('landing.nav.experiences');
    $navContact = $settings['nav_contact'] ?? __('landing.nav.about');
    $navBookBtn = $settings['nav_book_btn'] ?? __('landing.nav.book');
    $roomLinks = [
        ['key' => 'nav_rooms_all', 'label' => $settings['nav_rooms_all'] ?? __('landing.nav.rooms_all'), 'url' => route('landing.rooms')],
        ['key' => 'nav_rooms_2', 'label' => $settings['nav_rooms_2'] ?? __('landing.nav.rooms_2'), 'url' => route('landing.rooms', ['guests' => 2])],
        ['key' => 'nav_rooms_4', 'label' => $settings['nav_rooms_4'] ?? __('landing.nav.rooms_4'), 'url' => route('landing.rooms', ['guests' => 4])],
        ['key' => 'nav_rooms_6', 'label' => $settings['nav_rooms_6'] ?? __('landing.nav.rooms_6'), 'url' => route('landing.rooms', ['guests' => 6])],
    ];
@endphp

{{-- Sticky Scroll Navbar: โปร่งใสบน Hero -> เลื่อนลงมาเปลี่ยนเป็นแถบสีครีม/ขาวสว่างพร้อมเงาบาง (ตาม Reference) --}}
<header
    x-data="{
        open: false,
        rooms: false,
        scrolled: false,
        solid: {{ $forceSolid ? 'true' : 'false' }},
        get isLight() { return this.solid || (this.scrolled && !this.open); },
        onScroll() { this.scrolled = window.scrollY > 40; }
    }"
    x-init="onScroll()"
    @scroll.window.passive="onScroll()"
    @keydown.escape.window="open = false; rooms = false"
    :class="{
        'bg-[#FBF8F3]/95 backdrop-blur-md border-b border-[#E4D9CA] shadow-sm text-[#241D18]': isLight,
        'bg-[#17120F] shadow-2xl text-ivory': open,
        'bg-transparent text-ivory': !isLight && !open,
    }"
    class="fixed inset-x-0 top-0 z-50 transition-all duration-300 {{ $forceSolid ? 'bg-[#FBF8F3]/95 border-b border-[#E4D9CA] text-[#241D18]' : 'text-ivory' }}"
>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10">
        <div
            :class="isLight ? 'border-transparent h-16 lg:h-[72px]' : 'border-ivory/25 h-16 sm:h-20 lg:h-24'"
            class="flex items-center justify-between gap-2 sm:gap-6 border-b transition-all duration-300"
        >
            <a
                href="{{ route('landing.home') }}"
                {{ $vAttr('hotel_name', 'ชื่อแบรนด์บน Navbar') }}
                :class="isLight ? 'text-[#241D18] hover:text-[#8E633A]' : 'text-ivory hover:text-bronze-light'"
                class="font-display text-xl sm:text-3xl leading-none tracking-tight transition-colors duration-300 truncate min-w-0"
            >
                {{ $hotelName }}
            </a>

            <nav aria-label="เมนูหลัก" class="hidden lg:flex items-center gap-7 text-[13px] tracking-wide shrink-0">
                <a
                    href="{{ route('landing.home') }}"
                    {{ $vAttr('nav_home', 'เมนู: หน้าแรก') }}
                    :class="[
                        isLight ? 'text-[#241D18] hover:text-[#8E633A]' : 'text-ivory/90 hover:text-white',
                        {{ request()->routeIs('landing.home') ? 'true' : 'false' }} ? 'is-active font-semibold' : ''
                    ]"
                    class="nav-link-luxury transition-colors"
                >{{ $navHome }}</a>

                <div class="relative" @click.outside="rooms = false">
                    <button
                        type="button"
                        {{ $vAttr('nav_rooms', 'เมนู: ห้องพัก') }}
                        @click="rooms = !rooms"
                        :aria-expanded="rooms.toString()"
                        :class="[
                            isLight ? 'text-[#241D18] hover:text-[#8E633A]' : 'text-ivory/90 hover:text-white',
                            {{ request()->routeIs('landing.rooms*') ? 'true' : 'false' }} ? 'is-active font-semibold' : ''
                        ]"
                        class="nav-link-luxury inline-flex items-center gap-1.5 transition-colors"
                    >
                        {{ $navRooms }}
                        <x-icon name="chevron-down" class="w-3.5 h-3.5 transition-transform duration-300" ::class="rooms && 'rotate-180'" stroke="1.5" />
                    </button>
                    <div x-show="rooms" x-transition.origin.top x-cloak class="absolute left-1/2 -translate-x-1/2 mt-4 w-64 rounded-xl bg-ivory text-espresso shadow-xl ring-1 ring-espresso/10 py-2.5 overflow-hidden">
                        <p class="px-4 pt-1 pb-1.5 text-[10px] uppercase tracking-[0.2em] text-bronze font-semibold">{{ __('landing.pages.dropdown_rooms') }}</p>
                        @foreach($roomLinks as $link)
                            <a href="{{ $link['url'] }}" {{ $vAttr($link['key'], 'เมนูย่อยห้องพัก: '.$link['label']) }} class="flex items-center justify-between px-4 py-2 text-sm hover:bg-cream hover:text-bronze transition-colors">
                                <span>{{ $link['label'] }}</span>
                                <x-icon name="arrow-right" class="w-3.5 h-3.5 opacity-40" stroke="1.5" />
                            </a>
                        @endforeach
                    </div>
                </div>

                <a
                    href="{{ route('landing.articles') }}"
                    {{ $vAttr('nav_articles', 'เมนู: บทความ') }}
                    :class="[
                        isLight ? 'text-[#241D18] hover:text-[#8E633A]' : 'text-ivory/90 hover:text-white',
                        {{ request()->routeIs('landing.articles*') ? 'true' : 'false' }} ? 'is-active font-semibold' : ''
                    ]"
                    class="nav-link-luxury transition-colors"
                >{{ $navArticles }}</a>

                <a
                    href="{{ route('landing.gallery') }}"
                    {{ $vAttr('nav_gallery', 'เมนู: ประสบการณ์และบรรยากาศ') }}
                    :class="[
                        isLight ? 'text-[#241D18] hover:text-[#8E633A]' : 'text-ivory/90 hover:text-white',
                        {{ request()->routeIs('landing.gallery') ? 'true' : 'false' }} ? 'is-active font-semibold' : ''
                    ]"
                    class="nav-link-luxury transition-colors"
                >{{ $navGallery }}</a>

                <a
                    href="{{ route('landing.contact') }}"
                    {{ $vAttr('nav_contact', 'เมนู: ติดต่อเรา') }}
                    :class="[
                        isLight ? 'text-[#241D18] hover:text-[#8E633A]' : 'text-ivory/90 hover:text-white',
                        {{ request()->routeIs('landing.contact') ? 'true' : 'false' }} ? 'is-active font-semibold' : ''
                    ]"
                    class="nav-link-luxury transition-colors"
                >{{ $navContact }}</a>
            </nav>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                {{-- Language Switcher (TH / EN) --}}
                <div
                    :class="isLight ? 'border-[#E4D9CA] bg-white/90' : 'border-ivory/25 bg-espresso-deep/60'"
                    class="inline-flex items-center rounded-full border p-0.5 text-[11px] font-medium tracking-wider transition-colors duration-300"
                    role="group"
                    aria-label="Language switcher"
                >
                    <a
                        href="{{ route('lang.switch', 'th') }}"
                        :class="isLight
                            ? ('{{ $locale }}' === 'th' ? 'bg-[#241D18] text-[#FBF8F3]' : 'text-[#6E6257] hover:text-[#241D18]')
                            : ('{{ $locale }}' === 'th' ? 'bg-ivory text-espresso' : 'text-ivory/80 hover:text-white')"
                        class="px-2 sm:px-2.5 py-1 rounded-full transition-colors"
                    >TH</a>
                    <a
                        href="{{ route('lang.switch', 'en') }}"
                        :class="isLight
                            ? ('{{ $locale }}' === 'en' ? 'bg-[#241D18] text-[#FBF8F3]' : 'text-[#6E6257] hover:text-[#241D18]')
                            : ('{{ $locale }}' === 'en' ? 'bg-ivory text-espresso' : 'text-ivory/80 hover:text-white')"
                        class="px-2 sm:px-2.5 py-1 rounded-full transition-colors"
                    >EN</a>
                </div>

                {{-- Desktop Book Button: สลับจากกรอบทองโปร่งใส -> ปุ่มเข้มพื้นทึบตอน Scroll ลง --}}
                <a
                    href="{{ $lineUrl }}"
                    {{ $vAttr('nav_book_btn', 'ปุ่ม Navbar: จองห้องพัก') }}
                    target="_blank"
                    rel="noopener noreferrer"
                    :class="isLight
                        ? 'bg-[#241D18] text-[#FBF8F3] border-[#241D18] hover:bg-[#8E633A] hover:border-[#8E633A]'
                        : 'btn-gold-frame'"
                    class="btn-luxury hidden sm:inline-flex items-center justify-center gap-2 min-h-[40px] px-5 rounded-full border text-[13px] tracking-wide transition-colors duration-300"
                >
                    <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                    <span>{{ $navBookBtn }}</span>
                    <x-icon name="arrow-right" class="btn-arrow w-4 h-4 shrink-0" stroke="1.5" />
                </a>

                <button
                    type="button"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-controls="mobile-menu"
                    aria-label="{{ __('landing.nav.toggle_menu') }}"
                    :class="isLight ? 'border-[#C9A67E] text-[#241D18] hover:bg-[#F5EDE2]' : 'border-bronze-light/60 text-ivory hover:bg-ivory/10'"
                    class="lg:hidden inline-flex items-center justify-center w-10 h-10 sm:w-11 sm:h-11 rounded-full border transition-colors shrink-0"
                >
                    <x-icon name="menu" class="w-5 h-5" x-show="!open" stroke="1.5" />
                    <x-icon name="close" class="w-5 h-5" x-show="open" x-cloak stroke="1.5" />
                </button>
            </div>
        </div>
    </div>

    {{-- Mobile Drawer (พื้นทึบ #17120F อ่านชัด) --}}
    <div
        id="mobile-menu"
        x-show="open"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        x-cloak
        class="lg:hidden absolute inset-x-0 top-full z-50 bg-[#17120F] border-b border-bronze-light/25 shadow-2xl max-h-[calc(100dvh-4rem)] overflow-y-auto"
    >
        <nav aria-label="เมนูมือถือ" class="max-w-7xl mx-auto px-5 py-6 flex flex-col text-[15px] text-ivory">
            {{-- 1) เมนูนำทางหลักขึ้นก่อน --}}
            <a href="{{ route('landing.home') }}" class="py-3 px-1 border-b border-ivory/10 hover:text-bronze-light transition-colors {{ request()->routeIs('landing.home') ? 'text-bronze-light font-semibold' : '' }}">{{ $navHome }}</a>
            <a href="{{ route('landing.rooms') }}" class="py-3 px-1 border-b border-ivory/10 hover:text-bronze-light transition-colors {{ request()->routeIs('landing.rooms*') ? 'text-bronze-light font-semibold' : '' }}">{{ $navRooms }}</a>
            <a href="{{ route('landing.articles') }}" class="py-3 px-1 border-b border-ivory/10 hover:text-bronze-light transition-colors {{ request()->routeIs('landing.articles*') ? 'text-bronze-light font-semibold' : '' }}">{{ $navArticles }}</a>
            <a href="{{ route('landing.gallery') }}" class="py-3 px-1 border-b border-ivory/10 hover:text-bronze-light transition-colors {{ request()->routeIs('landing.gallery') ? 'text-bronze-light font-semibold' : '' }}">{{ $navGallery }}</a>
            <a href="{{ route('landing.contact') }}" class="py-3 px-1 border-b border-ivory/10 hover:text-bronze-light transition-colors {{ request()->routeIs('landing.contact') ? 'text-bronze-light font-semibold' : '' }}">{{ $navContact }}</a>

            {{-- 2) หมวดห้องพัก --}}
            <p class="text-[11px] uppercase tracking-[0.22em] text-bronze-light px-1 pt-5 pb-2">{{ __('landing.pages.dropdown_rooms') }}</p>
            @foreach($roomLinks as $link)
                <a href="{{ $link['url'] }}" class="py-2.5 px-1 border-b border-ivory/10 text-sm text-ivory/85 hover:text-bronze-light transition-colors">{{ $link['label'] }}</a>
            @endforeach

            <x-landing.button :href="$lineUrl" variant="gold-line" :external="true" class="mt-6 w-full">
                <x-icon name="line" class="btn-gold-icon w-4 h-4 text-bronze-light" stroke="1.5" />
                {{ __('landing.nav.book_line') }}
            </x-landing.button>
        </nav>
    </div>
</header>
