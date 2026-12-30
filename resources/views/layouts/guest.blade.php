<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <meta name="theme-color" content="#17120F">

        <title>{{ __('เข้าสู่ระบบหลังบ้าน') }} | {{ config('app.name', 'Aurelia Cove') }}</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}?v=2">

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Lora:wght@400;500&family=Noto+Sans+Thai:wght@400;500;600&family=Noto+Serif+Thai:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="antialiased min-h-[100dvh] bg-[#F5EDE2] text-[#241D18] flex items-center justify-center p-4 sm:p-6 lg:p-10" style="font-family: var(--font-sans);">
        <div class="w-full max-w-4xl bg-[#FBF8F3] border border-[#E4D9CA] rounded-2xl overflow-hidden shadow-xl grid grid-cols-1 lg:grid-cols-12">
            {{-- Brand Panel --}}
            <div class="lg:col-span-5 relative min-h-[210px] sm:min-h-[250px] lg:min-h-[520px] bg-[#17120F] text-[#FBF8F3] overflow-hidden flex flex-col justify-between p-6 sm:p-8">
                <img
                    src="/images/auth/login-hotel.jpg"
                    alt="{{ config('app.name', 'Aurelia Cove') }}"
                    width="864"
                    height="1152"
                    class="hero-kenburns absolute inset-0 w-full h-full object-cover"
                >
                <div class="page-hero-overlay absolute inset-0" aria-hidden="true"></div>

                <div class="relative z-10">
                    <span class="font-display text-2xl sm:text-3xl tracking-wide text-[#FBF8F3]">
                        {{ config('app.name', 'Aurelia Cove') }}
                    </span>
                </div>
            </div>

            {{-- กล่องแบบฟอร์มฝั่งขวา --}}
            <div class="lg:col-span-7 p-6 sm:p-10 lg:p-12 flex flex-col justify-center bg-[#FFFFFF]">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
