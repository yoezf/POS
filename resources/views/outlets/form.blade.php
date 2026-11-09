<x-app-layout :title="$outlet->exists ? 'Ubah outlet' : 'Tambah outlet'">
    <form method="POST" action="{{ $outlet->exists ? route('outlets.update', $outlet) : route('outlets.store') }}" class="bg-white border border-stone-200 rounded-xl p-5 space-y-4 max-w-xl">
        @csrf
        @if($outlet->exists) @method('put') @endif
        <div>
            <x-input-label for="name" value="Nama outlet *" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $outlet->name)" required maxlength="100" />
        </div>
        <div>
            <x-input-label for="address" value="Alamat (tercetak di struk)" />
            <x-text-input id="address" name="address" class="mt-1 block w-full" :value="old('address', $outlet->address)" maxlength="255" />
        </div>
        <div>
            <x-input-label for="phone" value="Telepon / WhatsApp (tercetak di struk)" />
            <x-text-input id="phone" name="phone" class="mt-1 block w-full" inputmode="tel" :value="old('phone', $outlet->phone)" maxlength="30" />
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('is_active', $outlet->is_active))>
            Outlet aktif
        </label>
        <div class="flex gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <a href="{{ route('outlets.index') }}" class="px-4 py-2 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
