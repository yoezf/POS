<x-app-layout title="Produk">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <form method="GET" class="flex flex-wrap items-end gap-2" role="search">
            <div>
                <label for="q" class="sr-only">Cari produk</label>
                <x-text-input id="q" name="q" :value="request('q')" placeholder="Cari nama atau SKU" />
            </div>
            <div>
                <label for="type" class="sr-only">Jenis</label>
                <select id="type" name="type" class="rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua jenis</option>
                    @foreach(\App\Models\Product::TYPES as $k => $v)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $v }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="category" class="sr-only">Kategori</label>
                <select id="category" name="category" class="rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Semua kategori</option>
                    @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) request('category') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <x-secondary-button type="submit">Cari</x-secondary-button>
        </form>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('products.create', ['type' => 'menu']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah menu</a>
            <a href="{{ route('products.create', ['type' => 'topping']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah topping</a>
            <a href="{{ route('products.create', ['type' => 'bahan']) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah bahan</a>
            <a href="{{ route('products.import') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"><x-heroicon-o-arrow-up-tray class="h-4 w-4" aria-hidden="true" />Impor dari Excel</a>
        </div>
    </div>

    <div class="bg-white border border-stone-200 rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3 text-right">Harga jual</th><th class="px-4 py-3 text-right">HPP</th><th class="px-4 py-3">Satuan</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($products as $p)
                    <tr @class(['text-stone-400' => !$p->is_active])>
                        <td class="px-4 py-3 font-medium">{{ $p->name }} @unless($p->is_active)<span class="text-xs">(nonaktif)</span>@endunless
                            @if($p->recipeItems->isNotEmpty())<span class="ml-1 text-xs rounded bg-amber-50 text-amber-800 px-1.5 py-0.5">resep</span>@endif</td>
                        <td class="px-4 py-3">{{ \App\Models\Product::TYPES[$p->type] }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $p->category->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $p->type === 'bahan' ? '-' : $rp($p->price) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $rp($p->unitCost()) }}</td>
                        <td class="px-4 py-3">{{ $p->unit->name }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('products.edit', $p) }}" class="inline-flex items-center gap-1 text-brand-700 font-medium hover:underline"><x-heroicon-o-pencil-square class="h-4 w-4" aria-hidden="true" />Ubah<span class="sr-only"> {{ $p->name }}</span></a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-stone-500">Belum ada produk. Mulai dari bahan, lalu menu dan resepnya.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
</x-app-layout>
