<x-app-layout title="Stok">
    @php $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ','); @endphp
    <form method="GET" class="flex flex-wrap items-end gap-2 mb-4" role="search">
        @if($outlets->count() > 1)
            <div>
                <label for="outlet" class="text-xs text-stone-600">Outlet</label>
                <select id="outlet" name="outlet" onchange="this.form.submit()" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
                </select>
            </div>
        @else
            <input type="hidden" name="outlet" value="{{ $outlet->id }}">
        @endif
        <div>
            <label for="q" class="text-xs text-stone-600">Cari</label>
            <x-text-input id="q" name="q" class="mt-1 block" :value="request('q')" placeholder="Nama barang" />
        </div>
        <label class="inline-flex items-center gap-2 text-sm pb-2">
            <input type="checkbox" name="low" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(request()->boolean('low')) onchange="this.form.submit()">
            Hanya yang menipis / minus
        </label>
        <x-secondary-button type="submit">Tampilkan</x-secondary-button>
    </form>

    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Barang</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3 text-right">Stok di {{ $outlet->name }}</th><th class="px-4 py-3">Satuan</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            @forelse($products as $p)
                <tbody class="border-t border-stone-100">
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $p->name }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ \App\Models\Product::TYPES[$p->type] }}</td>
                        <td @class(['px-4 py-3 text-right tabular-nums font-semibold', 'text-red-700' => $p->stock_qty < 0, 'text-amber-700' => $p->is_low && $p->stock_qty >= 0])>
                            {{ $num($p->stock_qty) }}
                            @if($p->stock_qty < 0)<span class="block text-xs font-normal">minus</span>@elseif($p->is_low)<span class="block text-xs font-normal">di bawah minimum {{ $num($p->min_stock) }}</span>@endif
                        </td>
                        <td class="px-4 py-3">{{ $p->unit->name }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            <a href="{{ route('stock.card', ['product' => $p, 'outlet' => $outlet->id]) }}" class="inline-flex items-center gap-1 text-brand-700 font-medium hover:underline"><x-heroicon-o-clipboard-document-list class="h-4 w-4" aria-hidden="true" />Kartu stok<span class="sr-only"> {{ $p->name }}</span></a>
                            @can('stock.count')
                                <button type="button" aria-expanded="false" aria-controls="adjust-{{ $p->id }}"
                                        onclick="const row = document.getElementById('adjust-{{ $p->id }}'); row.hidden = !row.hidden; this.setAttribute('aria-expanded', String(!row.hidden)); if (!row.hidden) row.querySelector('input[name=qty]').focus();"
                                        class="ml-3 inline-flex items-center gap-1 text-stone-700 font-medium hover:underline"><x-heroicon-o-adjustments-horizontal class="h-4 w-4" aria-hidden="true" />Atur stok<span class="sr-only"> {{ $p->name }}</span></button>
                            @endcan
                        </td>
                    </tr>
                    @can('stock.count')
                        <tr id="adjust-{{ $p->id }}" hidden class="bg-stone-50">
                            <td colspan="5" class="px-4 py-3">
                                <form method="POST" action="{{ route('stock.adjust') }}" class="flex flex-wrap items-end gap-3" x-data="{ mode: '{{ $p->stock_qty == 0 ? 'opening' : 'adjust' }}' }">
                                    @csrf
                                    <input type="hidden" name="outlet" value="{{ $outlet->id }}">
                                    <input type="hidden" name="product_id" value="{{ $p->id }}">
                                    <fieldset class="flex gap-4 text-sm">
                                        <legend class="sr-only">Cara mengatur stok {{ $p->name }}</legend>
                                        <label class="inline-flex items-center gap-1"><input type="radio" name="mode" value="opening" x-model="mode" class="text-brand-700 focus:ring-brand-600"> Jadikan stok</label>
                                        <label class="inline-flex items-center gap-1"><input type="radio" name="mode" value="adjust" x-model="mode" class="text-brand-700 focus:ring-brand-600"> Tambah / kurangi</label>
                                    </fieldset>
                                    <div class="w-36">
                                        <label class="text-xs text-stone-600" for="qty-{{ $p->id }}" x-text="mode === 'opening' ? 'Stok sebenarnya ({{ $p->unit->name }})' : 'Jumlah, minus untuk kurangi'"></label>
                                        <input id="qty-{{ $p->id }}" name="qty" type="number" step="any" required inputmode="decimal" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                                    </div>
                                    <div class="flex-1 min-w-48">
                                        <label class="text-xs text-stone-600" for="note-{{ $p->id }}" x-text="mode === 'opening' ? 'Catatan (opsional)' : 'Alasan *'"></label>
                                        <input id="note-{{ $p->id }}" name="note" maxlength="255" :required="mode === 'adjust'" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500" placeholder="mis. salah input kemarin">
                                    </div>
                                    <x-primary-button>Simpan</x-primary-button>
                                </form>
                            </td>
                        </tr>
                    @endcan
                </tbody>
            @empty
                <tbody><tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">Belum ada barang yang dihitung stoknya.</td></tr></tbody>
            @endforelse
        </table>
    </div>
    <p class="text-xs text-stone-500 mt-3">Menu yang punya resep tidak muncul di sini: stoknya dihitung dari bahan-bahannya.</p>
</x-app-layout>
