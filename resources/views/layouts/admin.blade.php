<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0B0B0F">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <title>@yield('title', 'Dashboard') — Aurelia Cove Backoffice</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    </noscript>

    <style>[x-cloak]{display:none!important;}</style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="admin-dark-inputs bg-[#0B0B0F] text-[#F4F4F6] antialiased font-sans selection:bg-[#A78BFA]/25 selection:text-white"
    x-data="{
        sidebarCollapsed: localStorage.getItem('admin_sidebar_collapsed') === 'true',
        mobileOpen: false,
        toggleSidebar() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('admin_sidebar_collapsed', String(this.sidebarCollapsed));
        }
    }"
    @keydown.escape.window="mobileOpen = false"
>
    <div class="min-h-screen flex bg-[#0B0B0F]">
        {{-- Sidebar --}}
        <x-sidebar :active="$activeNav ?? 'dashboard'" />

        {{-- Right Shell: Top Header + Dark Obsidian Workspace + Footer --}}
        <div class="flex-1 min-w-0 flex flex-col bg-[#0B0B0F]">
            <x-header :title="$pageTitle ?? 'Dashboard'" />

            <main class="flex-1 p-5 sm:p-7 lg:p-8 bg-[#0B0B0F]">
                @yield('content')
            </main>

            <x-footer />
        </div>
    </div>
</body>
</html>
