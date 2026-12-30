<x-guest-layout>
    <div class="mb-7">
        <h1 class="font-display font-normal text-3xl sm:text-4xl text-[#241D18] leading-tight">
            เข้าสู่ระบบหลังบ้าน
        </h1>
    </div>

    <x-ui.status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5" x-data="{ showPassword: false }">
        @csrf

        <div>
            <label for="username" class="block text-xs uppercase tracking-[0.14em] text-[#241D18] font-medium mb-1.5">
                ชื่อผู้ใช้ (Username)
            </label>
            <input
                id="username"
                type="text"
                name="username"
                value="{{ old('username') }}"
                required
                autofocus
                autocomplete="username"
                placeholder="admin"
                class="w-full min-h-[44px] px-4 py-2.5 rounded-lg border border-[#E4D9CA] bg-[#FBF8F3]/60 text-[16px] sm:text-sm text-[#241D18] placeholder-[#6E6257]/50 focus:border-[#8E633A] focus:ring-2 focus:ring-[#8E633A]/20 focus:bg-white transition-colors"
            >
            <x-ui.error :messages="$errors->get('username')" class="mt-1.5" />
        </div>

        <div>
            <label for="password" class="block text-xs uppercase tracking-[0.14em] text-[#241D18] font-medium mb-1.5">
                รหัสผ่าน (Password)
            </label>

            <div class="relative">
                <input
                    id="password"
                    :type="showPassword ? 'text' : 'password'"
                    name="password"
                    required
                    autocomplete="current-password"
                    placeholder="••••••••"
                    class="w-full min-h-[44px] pl-4 pr-16 py-2.5 rounded-lg border border-[#E4D9CA] bg-[#FBF8F3]/60 text-[16px] sm:text-sm text-[#241D18] placeholder-[#6E6257]/50 focus:border-[#8E633A] focus:ring-2 focus:ring-[#8E633A]/20 focus:bg-white transition-colors"
                >
                <button
                    type="button"
                    @click="showPassword = !showPassword"
                    class="absolute inset-y-0 right-0 px-3.5 text-xs font-medium text-[#6E6257] hover:text-[#241D18] transition-colors"
                    x-text="showPassword ? 'ซ่อน' : 'แสดง'"
                >แสดง</button>
            </div>
            <x-ui.error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer select-none">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-[#E4D9CA] text-[#8E633A] focus:ring-[#8E633A]"
                >
                <span class="text-sm text-[#6E6257]">จดจำการเข้าสู่ระบบ</span>
            </label>
        </div>

        <button
            type="submit"
            class="btn-luxury w-full min-h-[46px] px-6 py-3 rounded-lg bg-[#241D18] hover:bg-[#8E633A] text-[#FBF8F3] text-sm font-medium tracking-wide inline-flex items-center justify-center gap-2.5 transition-colors shadow-sm"
        >
            <span>เข้าสู่ระบบหลังบ้าน</span>
            <x-icon name="arrow-right" class="btn-arrow w-4 h-4 shrink-0" stroke="1.5" />
        </button>

        <div class="pt-5 mt-2 border-t border-[#E4D9CA]/80 flex items-center justify-between">
            <a
                href="{{ route('landing.home') }}"
                class="inline-flex items-center gap-2 text-sm text-[#8E633A] hover:text-[#241D18] transition-colors group"
            >
                <x-icon name="arrow-left" class="w-4 h-4 group-hover:-translate-x-1 transition-transform" stroke="1.5" />
                <span>กลับไปดูหน้าหลัก...</span>
            </a>
        </div>
    </form>
</x-guest-layout>
