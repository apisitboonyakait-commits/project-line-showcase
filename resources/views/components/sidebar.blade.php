@props([
    'active' => 'dashboard',
])

@php
    $pendingBookingsBadge = (int) ($adminPendingBookingsCount ?? 0);
    $unreadNotiBadge = (int) ($adminUnreadNotificationsCount ?? 0);
    $bookingBadge = max($pendingBookingsBadge, $unreadNotiBadge);

    $navGroups = [
        [
            'tag' => null,
            'items' => [
                ['key' => 'dashboard', 'label' => 'ภาพรวม', 'sub' => 'Dashboard', 'icon' => 'dashboard', 'href' => route('dashboard')],
            ],
        ],
        [
            'tag' => 'บริการ',
            'items' => [
                ['key' => 'bookings', 'label' => 'การจองห้องพัก', 'sub' => 'Bookings', 'icon' => 'calendar', 'href' => route('admin.bookings.index'), 'badge' => $bookingBadge],
                ['key' => 'addons', 'label' => 'บริการเสริม & ราคา', 'sub' => 'Add-ons', 'icon' => 'tag', 'href' => route('admin.addons.index')],
                ['key' => 'line_accounts', 'label' => 'บัญชีรับโอน (LINE)', 'sub' => 'Bank & LINE', 'icon' => 'line', 'href' => route('admin.line.accounts.index')],
            ],
        ],
        [
            'tag' => 'สถิติ & SEO',
            'items' => [
                ['key' => 'seo', 'label' => 'SEO & การเข้าชม', 'sub' => 'SEO Analytics', 'icon' => 'chart', 'href' => route('admin.seo.index')],
            ],
        ],
        [
            'tag' => 'จัดการหน้าเว็บ',
            'items' => [
                ['key' => 'settings_visual', 'label' => 'แก้ไขหน้าแรก (Visual)', 'sub' => 'Visual Editor', 'icon' => 'sparkles', 'href' => route('admin.settings.visual')],
                ['key' => 'content_rooms', 'label' => 'ห้องพัก', 'sub' => 'Rooms', 'icon' => 'bed', 'href' => route('admin.content.index', ['tab' => 'rooms'])],
                ['key' => 'content_articles', 'label' => 'บทความ', 'sub' => 'Articles', 'icon' => 'article', 'href' => route('admin.content.index', ['tab' => 'articles'])],
                ['key' => 'content_gallery', 'label' => 'แกลเลอรี', 'sub' => 'Gallery', 'icon' => 'gallery', 'href' => route('admin.content.index', ['tab' => 'gallery'])],
                ['key' => 'settings_general', 'label' => 'SEO & ข้อมูลติดต่อ', 'sub' => 'General Settings', 'icon' => 'settings', 'href' => route('admin.settings.general')],
            ],
        ],
    ];
@endphp

{{-- Mobile Backdrop --}}
<div
    x-show="mobileOpen"
    x-cloak
    x-transition:enter="transition-opacity ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition-opacity ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    @click="mobileOpen = false"
    class="fixed inset-0 z-40 bg-black/75 backdrop-blur-sm lg:hidden"
    aria-hidden="true"
></div>

{{-- Sidebar Shell (Dark Obsidian Collapsible + Mobile Drawer) --}}
<aside
    :class="[
        sidebarCollapsed ? 'lg:w-[78px]' : 'lg:w-64',
        mobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'
    ]"
    class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0E0E13] text-[#D4D4DD] border-r border-white/[0.07] flex flex-col transition-all duration-300 ease-out lg:static lg:shrink-0"
    aria-label="Admin Navigation"
>
    {{-- Brand Area --}}
    <div class="h-16 px-4 flex items-center justify-between border-b border-white/[0.07] shrink-0">
        <a
            href="{{ route('dashboard') }}"
            class="flex items-center gap-3 min-w-0"
            :class="sidebarCollapsed ? 'lg:justify-center lg:w-full' : ''"
        >
            <span class="w-9 h-9 rounded-lg bg-[#1A1A24] border border-white/10 text-[#F4F4F6] font-display text-xl font-medium inline-flex items-center justify-center shrink-0">
                A
            </span>
            <div x-show="!sidebarCollapsed || mobileOpen" class="min-w-0 leading-tight">
                <p class="font-display text-lg tracking-wide text-[#F4F4F6] truncate">Aurelia Cove</p>
                <p class="text-[10px] uppercase tracking-[0.2em] text-[#7D7D8E]">Backoffice</p>
            </div>
        </a>

        <button
            type="button"
            @click="mobileOpen = false"
            class="lg:hidden p-1.5 rounded-lg text-[#8E8E9E] hover:text-white hover:bg-white/[0.06] transition-colors"
            aria-label="ปิดเมนู"
        >
            <x-icon name="close" class="w-5 h-5" stroke="1.5" />
        </button>
    </div>

    {{-- Sectioned Flat Navigation --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-4">
        @foreach ($navGroups as $group)
            <div class="space-y-1">
                @if (! empty($group['tag']))
                    <p
                        x-show="!sidebarCollapsed || mobileOpen"
                        class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.14em] text-[#6E6E7E]"
                    >
                        {{ $group['tag'] }}
                    </p>
                    <div
                        x-show="sidebarCollapsed && !mobileOpen"
                        x-cloak
                        class="my-2 mx-2 border-t border-white/[0.07]"
                    ></div>
                @endif

                @foreach ($group['items'] as $item)
                    @php
                        $isActive = $active === $item['key'];
                        $badgeCount = (int) ($item['badge'] ?? 0);
                    @endphp
                    <a
                        href="{{ $item['href'] }}"
                        title="{{ $item['label'] }} ({{ $item['sub'] }})"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-0' : 'px-3'"
                        class="relative group flex items-center gap-3 py-2.5 rounded-xl text-sm transition-colors {{ $isActive
                            ? 'bg-[#171720] text-white border border-white/[0.11] shadow-sm'
                            : 'text-[#A0A0B0] hover:text-white hover:bg-white/[0.04] border border-transparent' }}"
                    >
                        <x-icon
                            :name="$item['icon']"
                            class="w-[18px] h-[18px] shrink-0 {{ $isActive ? 'text-[#C4B5FD]' : 'text-[#7A7A8B] group-hover:text-[#D4D4DD]' }}"
                            stroke="1.5"
                        />
                        <span x-show="!sidebarCollapsed || mobileOpen" class="truncate flex-1">{{ $item['label'] }}</span>
                        @if ($badgeCount > 0)
                            <span
                                x-show="!sidebarCollapsed || mobileOpen"
                                class="min-w-[20px] h-5 px-1.5 rounded-full bg-[#A78BFA] text-[#0B0B0F] text-[10px] font-bold inline-flex items-center justify-center tabular-nums"
                            >
                                {{ $badgeCount > 99 ? '99+' : $badgeCount }}
                            </span>
                            <span
                                x-show="sidebarCollapsed && !mobileOpen"
                                class="absolute top-1.5 right-2 w-2 h-2 rounded-full bg-[#A78BFA]"
                            ></span>
                        @endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </nav>
</aside>
