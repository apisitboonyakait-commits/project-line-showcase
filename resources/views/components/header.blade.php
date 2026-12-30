@props([
    'title' => 'Dashboard',
])

@php
    $adminName = auth('admin')->user()?->username ?? 'admin';
    $adminInitial = strtoupper(substr($adminName, 0, 1));
    $unreadCount = (int) ($adminUnreadNotificationsCount ?? 0);
    $notificationsList = $adminNotifications ?? collect();
@endphp

<header class="h-16 bg-[#0E0E13] text-[#E4E4EC] border-b border-white/[0.07] px-4 sm:px-6 flex items-center justify-between gap-4 shrink-0">
    {{-- Left: Sidebar Toggle + Page Title --}}
    <div class="flex items-center gap-3 min-w-0 flex-1">
        {{-- Mobile Drawer Button --}}
        <button
            type="button"
            @click="mobileOpen = true"
            class="lg:hidden p-2 rounded-lg text-[#9D9DAE] hover:text-white hover:bg-white/[0.06] transition-colors"
            aria-label="เปิดเมนู"
        >
            <x-icon name="menu" class="w-5 h-5" stroke="1.5" />
        </button>

        {{-- Desktop Collapse / Expand Button --}}
        <button
            type="button"
            @click="toggleSidebar()"
            class="hidden lg:inline-flex items-center justify-center p-2 rounded-lg text-[#9D9DAE] hover:text-white hover:bg-white/[0.06] transition-colors"
            :title="sidebarCollapsed ? 'ขยายแถบเมนูด้านข้าง' : 'หุบแถบเมนูด้านข้าง'"
            aria-label="สลับขนาดแถบเมนูด้านข้าง"
        >
            <x-icon name="panel-left" class="w-5 h-5" stroke="1.5" />
        </button>

        <span class="text-sm font-medium text-[#F4F4F6] truncate">{{ $title }}</span>
    </div>

    {{-- Right: View Website + Notification Bell + Admin Profile Menu --}}
    <div class="flex items-center gap-2.5 sm:gap-3 shrink-0">
        {{-- View Website Button --}}
        <a
            href="{{ route('landing.home') }}"
            target="_blank"
            rel="noopener noreferrer"
            title="ดูหน้าเว็บหลัก"
            class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-[#15151C] border border-white/[0.07] text-xs font-medium text-[#D4D4DD] hover:text-white hover:border-white/15 transition-colors"
        >
            <x-icon name="external" class="w-3.5 h-3.5 text-[#C4B5FD]" stroke="1.5" />
            <span class="hidden sm:inline">ดูหน้าเว็บ</span>
        </a>

        {{-- Notification Bell Dropdown (Auto-poll ทุก 30 วินาทีเพื่อรับแจ้งเตือนจองออนไลน์ทันที) --}}
        <div
            class="relative"
            x-data="{
                notiOpen: false,
                unreadCount: {{ $unreadCount }},
                items: @js($notificationsList->map(fn ($n) => [
                    'id' => $n->id,
                    'title' => $n->title,
                    'message' => $n->message,
                    'is_read' => (bool) $n->is_read,
                    'created_human' => $n->created_at?->diffForHumans() ?? '',
                    'open_url' => route('admin.notifications.open', $n),
                ])->values()),
                async poll() {
                    try {
                        const res = await fetch('{{ route('admin.notifications.poll') }}', { headers: { 'Accept': 'application/json' } });
                        if (!res.ok) return;
                        const data = await res.json();
                        this.unreadCount = Number(data.unread_count || 0);
                        if (Array.isArray(data.notifications)) this.items = data.notifications;
                    } catch (_) {}
                },
                init() {
                    setInterval(() => { if (!document.hidden) this.poll(); }, 30000);
                }
            }"
            @click.outside="notiOpen = false"
        >
            <button
                type="button"
                @click="notiOpen = !notiOpen; if (notiOpen) poll();"
                title="การแจ้งเตือนการจอง"
                class="relative p-2 rounded-xl bg-[#15151C] border border-white/[0.07] text-[#9D9DAE] hover:text-white hover:border-white/15 transition-colors"
                aria-label="การแจ้งเตือน"
            >
                <x-icon name="bell" class="w-4 h-4" stroke="1.5" />
                <span
                    x-show="unreadCount > 0"
                    x-cloak
                    x-text="unreadCount > 9 ? '9+' : unreadCount"
                    class="absolute -top-1 -right-1 min-w-[16px] h-4 px-1 rounded-full bg-[#A78BFA] text-[#0B0B0F] text-[9px] font-bold inline-flex items-center justify-center tabular-nums"
                ></span>
            </button>

            <div
                x-show="notiOpen"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-80 sm:w-96 rounded-2xl bg-[#16161E] border border-white/[0.1] shadow-2xl overflow-hidden z-50"
            >
                <div class="px-4 py-3 border-b border-white/[0.07] flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="text-xs font-semibold text-white">การแจ้งเตือน</span>
                        <span
                            x-show="unreadCount > 0"
                            x-cloak
                            x-text="unreadCount + ' ใหม่'"
                            class="px-1.5 py-0.5 rounded-md bg-[#A78BFA]/20 text-[#DDD6FE] text-[10px] font-semibold"
                        ></span>
                    </div>
                    <form x-show="unreadCount > 0" x-cloak method="POST" action="{{ route('admin.notifications.read-all') }}">
                        @csrf
                        <button type="submit" class="text-[11px] text-[#C4B5FD] hover:text-white transition-colors">อ่านทั้งหมด</button>
                    </form>
                </div>

                <div class="max-h-80 overflow-y-auto divide-y divide-white/[0.05]">
                    <template x-if="items.length === 0">
                        <div class="px-4 py-8 text-center text-xs text-[#7D7D8E]">
                            ยังไม่มีการแจ้งเตือนใหม่
                        </div>
                    </template>
                    <template x-for="noti in items" :key="noti.id">
                        <a
                            :href="noti.open_url"
                            :class="noti.is_read ? 'opacity-65' : 'bg-[#A78BFA]/[0.05]'"
                            class="block px-4 py-3 hover:bg-white/[0.04] transition-colors"
                        >
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-medium text-white leading-snug" x-text="noti.title"></p>
                                <span x-show="!noti.is_read" class="mt-1 w-2 h-2 rounded-full bg-[#A78BFA] shrink-0"></span>
                            </div>
                            <p x-show="noti.message" class="text-[11px] text-[#9D9DAE] mt-1 truncate" x-text="noti.message"></p>
                            <p class="text-[10px] text-[#6E6E7E] mt-1" x-text="noti.created_human"></p>
                        </a>
                    </template>
                </div>

                <div class="px-4 py-2.5 border-t border-white/[0.07] bg-[#121219] text-center">
                    <a href="{{ route('admin.bookings.index') }}" class="text-[11px] font-medium text-[#C4B5FD] hover:text-white">
                        ดูรายการจองทั้งหมด &rarr;
                    </a>
                </div>
            </div>
        </div>

        {{-- Admin Dropdown --}}
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button
                type="button"
                @click="open = !open"
                class="flex items-center gap-2.5 pl-1.5 pr-2.5 py-1.5 rounded-xl bg-[#15151C] border border-white/[0.07] hover:border-white/15 transition-colors"
            >
                <span class="w-7 h-7 rounded-lg bg-[#A78BFA]/20 border border-[#A78BFA]/40 text-[#DDD6FE] text-xs font-semibold inline-flex items-center justify-center">
                    {{ $adminInitial }}
                </span>
                <div class="hidden sm:block text-left leading-tight">
                    <p class="text-xs font-medium text-[#F4F4F6]">{{ $adminName }}</p>
                    <p class="text-[10px] text-[#7D7D8E]">Admin</p>
                </div>
                <x-icon name="chevron-down" class="w-3.5 h-3.5 text-[#7D7D8E] hidden sm:block" stroke="1.5" />
            </button>

            <div
                x-show="open"
                x-cloak
                x-transition:enter="transition ease-out duration-150"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                x-transition:leave="transition ease-in duration-100"
                x-transition:leave-start="opacity-100 scale-100"
                x-transition:leave-end="opacity-0 scale-95"
                class="absolute right-0 mt-2 w-44 rounded-xl bg-[#16161E] border border-white/[0.09] shadow-2xl py-1.5 z-50"
            >
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="w-full flex items-center gap-2.5 px-3.5 py-2 text-xs text-[#FDA4AF] hover:bg-rose-500/10 transition-colors"
                    >
                        <x-icon name="logout" class="w-4 h-4" stroke="1.5" />
                        <span>ออกจากระบบ</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
