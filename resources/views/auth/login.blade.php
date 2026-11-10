<x-guest-layout>
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div>
            <x-input-label for="username" value="Nama pengguna" />
            <x-text-input id="username" class="block mt-1 w-full" type="text" name="username" :value="old('username')"
                required autofocus autocomplete="username" autocapitalize="none" spellcheck="false" />
            <x-input-error :messages="$errors->get('username')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input id="password" class="block mt-1 w-full" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-brand-700 shadow-sm focus:ring-brand-600" name="remember">
                <span class="ms-2 text-sm text-gray-600">Ingat saya di perangkat ini</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button class="w-full justify-center py-3">Masuk</x-primary-button>
        </div>
    </form>
    @if(\App\Models\Setting::get('demo') === '1')
        <div class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-950">
            <p class="font-semibold">Mode demo: Dapur Nusantara</p>
            <p class="mt-1">Masuk sebagai <strong>pemilik</strong>, kasir <strong>sari</strong> atau <strong>budi</strong>, <strong>dapur</strong>, atau <strong>gudang</strong>.
                Kata sandi: <strong>{{ \App\Models\Setting::get('demo_password') }}</strong></p>
        </div>
    @endif
</x-guest-layout>
