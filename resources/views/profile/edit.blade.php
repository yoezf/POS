<x-app-layout title="Profil saya" icon="user-circle">
    <div class="grid gap-6 max-w-xl">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5" aria-labelledby="profil-data">
            <h2 id="profil-data" class="font-semibold mb-1">Data diri</h2>
            <p class="text-sm text-stone-600 mb-4">Nama pengguna untuk masuk: <b>{{ $user->username }}</b> (diubah oleh admin).</p>
            <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
                @csrf
                @method('patch')
                <div>
                    <x-input-label for="name" value="Nama" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $user->name)" required maxlength="100" />
                </div>
                <div>
                    <x-input-label for="phone" value="Telepon / WhatsApp" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full" inputmode="tel" :value="old('phone', $user->phone)" maxlength="30" />
                </div>
                <div>
                    <x-input-label for="email" value="Email (opsional)" />
                    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" />
                </div>
                <x-primary-button>Simpan</x-primary-button>
            </form>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5" aria-labelledby="profil-sandi">
            <h2 id="profil-sandi" class="font-semibold mb-4">Ganti kata sandi</h2>
            <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                @csrf
                @method('put')
                <div>
                    <x-input-label for="current_password" value="Kata sandi sekarang" />
                    <x-text-input id="current_password" name="current_password" type="password" class="mt-1 block w-full" autocomplete="current-password" />
                    <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password" value="Kata sandi baru" />
                    <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                    <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="password_confirmation" value="Ulangi kata sandi baru" />
                    <x-text-input id="password_confirmation" name="password_confirmation" type="password" class="mt-1 block w-full" autocomplete="new-password" />
                </div>
                <x-primary-button>Ganti kata sandi</x-primary-button>
                @if (session('status') === 'password-updated')
                    <p class="text-sm text-emerald-700" role="status">Kata sandi sudah diganti.</p>
                @endif
            </form>
        </section>
    </div>
</x-app-layout>
