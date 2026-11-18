<x-app-layout title="Label barcode">
    <form method="POST" action="{{ route('products.labels.make') }}" id="label-form" class="max-w-3xl space-y-4"
          x-data="{ all: false, toggle() { document.querySelectorAll('.pick').forEach(c => { c.checked = this.all; c.dispatchEvent(new Event('change')); }); } }">
        @csrf
        <p class="text-sm text-stone-600">Pilih produk dan jumlah label. Produk tanpa barcode bisa dibuatkan kodenya dulu (kode toko sendiri), lalu dicetak dan ditempel di produk. Kasir memindainya dengan kamera HP atau tablet.</p>

        <div class="bg-white border border-stone-100 rounded-2xl shadow-card divide-y divide-stone-100">
            <label class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium bg-stone-50 rounded-t-2xl">
                <input type="checkbox" x-model="all" @change="toggle()" class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-600"> Pilih semua
            </label>
            @forelse($products as $p)
                <div class="flex items-center gap-3 px-4 py-2.5" x-data="{ on: {{ $p->barcode ? 'true' : 'false' }} }">
                    <input type="checkbox" x-model="on" class="pick h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-600" aria-label="Pilih {{ $p->name }}"
                           @change="$refs.n.value = on ? (Number($refs.n.value) || 1) : 0">
                    <span class="min-w-0 flex-1">
                        <span class="block font-medium truncate">{{ $p->name }}</span>
                        <span class="block text-xs {{ $p->barcode ? 'font-mono text-stone-500' : 'text-kunyit-800' }}">{{ $p->barcode ?: 'belum punya barcode' }}</span>
                    </span>
                    <label class="text-xs text-stone-500">Jumlah
                        <input x-ref="n" type="number" min="0" max="100" name="copies[{{ $p->id }}]" value="{{ $p->barcode ? 1 : 0 }}" :disabled="!on"
                               class="ml-1 w-16 rounded-md border-stone-300 py-1 text-right text-sm focus:border-brand-500 focus:ring-brand-500 disabled:bg-stone-100">
                    </label>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-stone-500">Belum ada menu aktif.</p>
            @endforelse
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <x-input-label for="layout" value="Ukuran label" />
                <select id="layout" name="layout" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="a4">Lembar A4, 3 kolom (stiker label A4)</option>
                    <option value="kecil">Label kecil 50 x 30 mm (printer label)</option>
                </select>
            </div>
            <label class="flex items-end gap-2 pb-2 text-sm"><input type="checkbox" name="harga" value="1" class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-600"> Cetak harga di label</label>
        </div>

        <div class="flex flex-wrap gap-3">
            <x-secondary-button type="submit" class="gap-2"><x-heroicon-o-sparkles class="h-4 w-4" aria-hidden="true" />Buat barcode untuk yang belum punya</x-secondary-button>
            <button type="submit" formaction="{{ route('products.labels.print') }}" formtarget="_blank" class="inline-flex items-center gap-2 rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"><x-heroicon-o-printer class="h-4 w-4" aria-hidden="true" />Cetak label</button>
        </div>
    </form>
</x-app-layout>
