<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>404 | {{ config('app.name', 'Aurelia Cove') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Lora:wght@400;500&family=Noto+Serif+Thai:wght@400;500;600&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing-body antialiased min-h-[100dvh] flex flex-col justify-between bg-[#F5EDE2] text-[#241D18]">
    <header class="w-full border-b border-[#E4D9CA] bg-[#FBF8F3]/90">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-10 h-16 sm:h-20 flex items-center justify-between">
            <a href="{{ route('landing.home') }}" class="font-display text-2xl sm:text-3xl text-[#241D18]">
                Aurelia Cove
            </a>
            <a href="{{ route('landing.home') }}" class="text-xs uppercase tracking-[0.18em] text-[#8E633A] hover:text-[#241D18] transition-colors">
                {{ app()->getLocale() === 'en' ? 'Back Home' : 'กลับหน้าแรก' }}
            </a>
        </div>
    </header>

    <main class="flex-1 flex items-center justify-center px-4 py-16">
        <div class="max-w-lg w-full bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl p-8 sm:p-12 text-center shadow-sm">
            <p class="text-xs uppercase tracking-[0.26em] text-[#8E633A] font-semibold">Error 404</p>
            <h1 class="font-display text-6xl sm:text-7xl font-normal text-[#241D18] mt-3 leading-none">404</h1>
            <p class="font-display italic text-2xl text-[#241D18] mt-4">
                {{ app()->getLocale() === 'en' ? 'Page Not Found' : 'ไม่พบหน้าที่คุณต้องการ' }}
            </p>
            <p class="text-sm text-[#6E6257] mt-3 leading-relaxed">
                {{ app()->getLocale() === 'en'
                    ? 'The page you are looking for may have been moved or does not exist.'
                    : 'ลิงก์นี้อาจถูกย้าย ลบออก หรือพิมพ์ URL ไม่ถูกต้อง' }}
            </p>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <x-landing.button :href="route('landing.home')" variant="gold-line" class="w-full sm:w-auto">
                    {{ app()->getLocale() === 'en' ? 'Return Home' : 'กลับหน้าแรก' }}
                </x-landing.button>
                <x-landing.button :href="route('landing.rooms')" variant="gold-outline-light" class="w-full sm:w-auto">
                    {{ app()->getLocale() === 'en' ? 'Explore Rooms' : 'ดูห้องพักทั้งหมด' }}
                </x-landing.button>
            </div>
        </div>
    </main>

    <footer class="py-5 text-center text-xs text-[#6E6257] border-t border-[#E4D9CA]">
        © {{ date('Y') }} Aurelia Cove. Travel. Indulge. Belong.
    </footer>
</body>
</html>
