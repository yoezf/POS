<x-app-layout :title="$user->exists ? 'Ubah pengguna' : 'Tambah pengguna'">
    <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4 max-w-xl">
        @csrf
        @if($user->exists) @method('put') @endif
        <div>
            <x-input-label for="name" value="Nama *" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $user->name)" required maxlength="100" />
        </div>
        <div>
            <x-input-label for="username" value="Nama pengguna untuk masuk *" />
            <x-text-input id="username" name="username" class="mt-1 block w-full font-mono" :value="old('username', $user->username)" required maxlength="50"
                autocapitalize="none" spellcheck="false" placeholder="mis. kasir1" />
            <p class="text-xs text-stone-500 mt-1">Huruf kecil, angka, titik, garis bawah, atau tanda minus.</p>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="role" value="Peran *" />
                <select id="role" name="role" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500" required>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" @selected(old('role', $user->roles->first()->name ?? 'Kasir') === $role->name)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="outlet_id" value="Outlet" />
                <select id="outlet_id" name="outlet_id" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua outlet</option>
                    @foreach($outlets as $outlet)
                        <option value="{{ $outlet->id }}" @selected((string) old('outlet_id', $user->outlet_id) === (string) $outlet->id)>{{ $outlet->name }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-stone-500 mt-1">Kasir sebaiknya diikat ke satu outlet.</p>
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="phone" value="Telepon / WhatsApp" />
                <x-text-input id="phone" name="phone" class="mt-1 block w-full" inputmode="tel" :value="old('phone', $user->phone)" maxlength="30" />
            </div>
            <div>
                <x-input-label for="email" value="Email (opsional)" />
                <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" />
            </div>
        </div>
        <div>
            <x-input-label for="password" :value="$user->exists ? 'Kata sandi baru (kosongkan bila tidak diganti)' : 'Kata sandi *'" />
            <x-text-input id="password" name="password" type="password" class="mt-1 block w-full" autocomplete="new-password" :required="!$user->exists" minlength="8" />
            <p class="text-xs text-stone-500 mt-1">Minimal 8 karakter.</p>
        </div>
        <div>
            <x-input-label for="pin" value="PIN atasan (opsional)" />
            <x-text-input id="pin" name="pin" type="password" inputmode="numeric" class="mt-1 block w-40 tracking-widest" autocomplete="off" maxlength="6" />
            <x-input-error :messages="$errors->get('pin')" class="mt-1" />
            <p class="text-xs text-stone-500 mt-1">4 sampai 6 angka. Dipakai atasan untuk menyetujui pembatalan di layar kasir. {{ $user->pin_hash ? 'PIN sudah diatur; isi untuk menggantinya.' : 'Belum diatur.' }}</p>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('is_active', $user->is_active))>
            Akun aktif (bisa masuk)
        </label>
        <div class="flex gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <a href="{{ route('users.index') }}" class="px-4 py-2 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
