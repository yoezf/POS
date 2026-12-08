<x-guest-layout>
    <h2 class="text-xl font-extrabold tracking-tight">Masuk</h2>
    <p class="mt-1 text-sm text-stone-500">Gunakan nama pengguna dan kata sandi dari pemilik usaha.</p>

    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="mt-5 space-y-4" x-data="{ show: false }">
        @csrf

        <div>
            <label for="username" class="text-sm font-medium text-stone-700">Nama pengguna</label>
            <div class="relative mt-1.5">
                <x-heroicon-o-user class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-brand-600" aria-hidden="true" />
                <input id="username" name="username" type="text" value="{{ old('username') }}" required autocomplete="username" autocapitalize="none" spellcheck="false"
                       placeholder="mis. kasir1" x-init="if (window.innerWidth >= 768) $el.focus()"
                       class="block w-full rounded-xl border-stone-200 bg-stone-50 py-3 pl-11 pr-3 text-base placeholder:text-stone-400 focus:border-brand-500 focus:bg-white focus:ring-brand-500 @error('username') border-cabai-400 @enderror">
            </div>
            <x-input-error :messages="$errors->get('username')" class="mt-1.5" />
        </div>

        <div>
            <label for="password" class="text-sm font-medium text-stone-700">Kata sandi</label>
            <div class="relative mt-1.5">
                <x-heroicon-o-lock-closed class="pointer-events-none absolute left-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-brand-600" aria-hidden="true" />
                <input id="password" name="password" x-bind:type="show ? 'text' : 'password'" type="password" required autocomplete="current-password" placeholder="Kata sandi"
                       class="block w-full rounded-xl border-stone-200 bg-stone-50 py-3 pl-11 pr-12 text-base placeholder:text-stone-400 focus:border-brand-500 focus:bg-white focus:ring-brand-500">
                <button type="button" @click="show = !show" :aria-pressed="show" :aria-label="show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                        class="absolute right-1.5 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-lg text-stone-500 hover:text-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <x-heroicon-o-eye x-show="!show" class="h-5 w-5" aria-hidden="true" />
                    <x-heroicon-o-eye-slash x-show="show" x-cloak class="h-5 w-5" aria-hidden="true" />
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-1.5" />
        </div>

        @unless(\App\Support\TenantAddress::usesIp())
            <label for="remember_me" class="flex items-center gap-2.5 py-1 text-sm text-stone-600">
                <input id="remember_me" type="checkbox" name="remember" class="h-5 w-5 rounded-md border-stone-300 text-brand-700 focus:ring-brand-600">
                Ingat saya di perangkat ini
            </label>
        @endunless

        <button type="submit" class="w-full rounded-full bg-brand-700 py-3.5 text-base font-semibold text-white shadow-md shadow-brand-900/20 transition hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2 active:scale-[.99]">
            Masuk
        </button>
    </form>

    @if(\App\Models\Setting::get('demo') === '1')
        <div class="mt-5 rounded-2xl border border-kunyit-200 bg-kunyit-50 p-3.5 text-sm text-kunyit-900">
            <p class="font-semibold">Mode demo: Dapur Nusantara</p>
            <p class="mt-1">Masuk sebagai <strong>pemilik</strong>, kasir <strong>sari</strong> atau <strong>budi</strong>, <strong>dapur</strong>, atau <strong>gudang</strong>.
                Kata sandi: <strong>{{ \App\Models\Setting::get('demo_password') }}</strong></p>
        </div>
    @endif

    <p class="mt-5 hidden text-center text-xs text-stone-400 md:block">{{ config('pos.product.name') }}</p>
</x-guest-layout>
