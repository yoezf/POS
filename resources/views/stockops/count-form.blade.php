<x-app-layout title="Hitung stok">
    <div class="flex flex-wrap items-end gap-3 mb-4">
        @include('stockops._outlet', ['keep' => array_filter(['kategori' => request('kategori')])])
        <form method="GET" class="flex items-end gap-2">
            <input type="hidden" name="outlet" value="{{ $outlet->id }}">
            <div>
                <label for="kategori" class="text-xs text-stone-600">Kategori</label>
                <select id="kategori" name="kategori" onchange="this.form.submit()" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) request('kategori') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
        </form>
    </div>
    <form method="POST" action="{{ route('counts.store') }}" class="grid gap-4 max-w-2xl" onsubmit="return confirm('Simpan hasil hitung? Stok di sistem akan disamakan dengan angka ini.')">
        @csrf
        <input type="hidden" name="outlet" value="{{ $outlet->id }}">
        <p class="text-sm text-stone-600">Isi jumlah yang ada di tempat. Barang yang dikosongkan tidak ikut dihitung (stoknya tidak diubah).</p>
        <div class="bg-white border border-stone-100 rounded-2xl shadow-card divide-y divide-stone-100">
            @forelse($products as $p)
                <div class="flex items-center justify-between gap-3 px-4 py-2">
                    <label for="c-{{ $p->id }}" class="text-sm">{{ $p->name }} <span class="text-xs text-stone-500">{{ $p->category->name ?? '' }}</span></label>
                    <span class="flex items-center gap-2">
                        <input id="c-{{ $p->id }}" name="counted[{{ $p->id }}]" type="number" step="any" min="0" inputmode="decimal" value="{{ old('counted.' . $p->id) }}" class="w-28 rounded-md border-stone-300 text-right focus:border-brand-500 focus:ring-brand-500">
                        <span class="w-12 text-sm text-stone-600">{{ $p->unit->name }}</span>
                    </span>
                </div>
            @empty
                <p class="p-4 text-sm text-stone-500">Tidak ada barang yang stoknya dihitung.</p>
            @endforelse
        </div>
        <div>
            <x-input-label for="note" value="Catatan (opsional)" />
            <x-text-input id="note" name="note" class="mt-1 block w-full" maxlength="255" :value="old('note')" placeholder="mis. hitung akhir bulan" />
        </div>
        <div><x-primary-button class="py-3">Simpan hasil hitung</x-primary-button></div>
    </form>
</x-app-layout>
