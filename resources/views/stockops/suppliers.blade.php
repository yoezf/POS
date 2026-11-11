<x-app-layout title="Supplier">
    <div class="grid gap-6 max-w-4xl">
        <form method="POST" action="{{ route('suppliers.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-48">
                <x-input-label for="new-name" value="Supplier baru *" />
                <x-text-input id="new-name" name="name" class="mt-1 block w-full" required maxlength="100" placeholder="mis. Toko Sumber Rejeki" />
            </div>
            <div class="w-44">
                <x-input-label for="new-phone" value="Telepon / WA" />
                <x-text-input id="new-phone" name="phone" class="mt-1 block w-full" inputmode="tel" maxlength="30" />
            </div>
            <div class="flex-1 min-w-48">
                <x-input-label for="new-address" value="Alamat" />
                <x-text-input id="new-address" name="address" class="mt-1 block w-full" maxlength="255" />
            </div>
            <x-primary-button class="gap-2"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah</x-primary-button>
        </form>

        <div class="bg-white border border-stone-100 rounded-2xl shadow-card divide-y divide-stone-100">
            @forelse($suppliers as $s)
                <form method="POST" action="{{ route('suppliers.update', $s) }}" class="p-3 flex flex-wrap items-center gap-3">
                    @csrf
                    @method('put')
                    <label class="sr-only" for="name-{{ $s->id }}">Nama supplier</label>
                    <x-text-input id="name-{{ $s->id }}" name="name" class="flex-1 min-w-40" required maxlength="100" :value="$s->name" />
                    <label class="sr-only" for="phone-{{ $s->id }}">Telepon</label>
                    <x-text-input id="phone-{{ $s->id }}" name="phone" class="w-36" maxlength="30" :value="$s->phone" placeholder="Telepon" />
                    <label class="sr-only" for="addr-{{ $s->id }}">Alamat</label>
                    <x-text-input id="addr-{{ $s->id }}" name="address" class="flex-1 min-w-40" maxlength="255" :value="$s->address" placeholder="Alamat" />
                    <label class="inline-flex items-center gap-1 text-sm">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked($s->is_active)> Aktif
                    </label>
                    <span class="text-xs text-stone-500 w-24">{{ $s->purchases_count }} pembelian</span>
                    <x-secondary-button type="submit">Simpan</x-secondary-button>
                </form>
            @empty
                <p class="p-4 text-sm text-stone-500">Belum ada supplier.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
