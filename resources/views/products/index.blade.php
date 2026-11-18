<x-app-layout title="Produk">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <form method="GET" class="flex flex-wrap items-end gap-2" role="search">
            <div class="w-full sm:w-auto">
                <label for="q" class="sr-only">Cari produk</label>
                <x-text-input id="q" name="q" type="search" class="w-full sm:w-64" :value="request('q')" placeholder="Cari nama atau SKU" />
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
            <a href="{{ route('products.labels') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"><x-heroicon-o-qr-code class="h-4 w-4" aria-hidden="true" />Label barcode</a>
            <a href="{{ route('products.import') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"><x-heroicon-o-arrow-up-tray class="h-4 w-4" aria-hidden="true" />Impor dari Excel</a>
        </div>
    </div>

    @php
        // Type badge: the word is always shown; the colour only helps scanning.
        $typeBadge = ['menu' => 'bg-brand-50 text-brand-700', 'topping' => 'bg-kunyit-50 text-kunyit-800', 'bahan' => 'bg-pandan-50 text-pandan-700'];
    @endphp
    {{-- Phone: one card per product --}}
    <ul class="sm:hidden space-y-2" role="list">
        @forelse($products as $p)
            <li>
                <a href="{{ route('products.edit', $p) }}" @class(['block bg-white border border-stone-100 rounded-2xl shadow-card p-3 active:bg-stone-50', 'opacity-60' => !$p->is_active])>
                    <span class="flex items-start justify-between gap-3">
                        <span class="flex min-w-0 items-center gap-3">
                          <x-product-thumb :product="$p" class="h-12 w-12" icon="h-6 w-6" />
                          <span class="min-w-0">
                            <span class="block font-semibold truncate">{{ $p->name }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-1.5 text-xs">
                                <span class="rounded-full px-2 py-0.5 font-semibold {{ $typeBadge[$p->type] }}">{{ \App\Models\Product::TYPES[$p->type] }}</span>
                                @if($p->category)<span class="text-stone-500">{{ $p->category->name }}</span>@endif
                                @if($p->recipeItems->isNotEmpty())<span class="text-stone-500">· resep</span>@endif
                                @unless($p->is_active)<span class="text-stone-500">· nonaktif</span>@endunless
                            </span>
                          </span>
                        </span>
                        <span class="text-right shrink-0">
                            <span class="block font-bold tabular-nums">{{ $p->type === 'bahan' ? $rp($p->unitCost()) : $rp($p->price) }}</span>
                            <span class="block text-xs text-stone-500 tabular-nums">{{ $p->type === 'bahan' ? 'per ' . $p->unit->name : 'HPP ' . $rp($p->unitCost()) }}</span>
                        </span>
                    </span>
                </a>
            </li>
        @empty
            <li class="bg-white border border-stone-100 rounded-2xl shadow-card p-6 text-center text-stone-500">Belum ada produk. Mulai dari bahan, lalu menu dan resepnya.</li>
        @endforelse
    </ul>

    <div class="hidden sm:block bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3 text-right">Harga jual</th><th class="px-4 py-3 text-right">HPP</th><th class="px-4 py-3">Satuan</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($products as $p)
                    <tr @class(['text-stone-400' => !$p->is_active])>
                        <td class="px-4 py-2.5 font-medium"><div class="flex items-center gap-3"><x-product-thumb :product="$p" class="h-9 w-9" /><span>{{ $p->name }} @unless($p->is_active)<span class="text-xs">(nonaktif)</span>@endunless
                            @if($p->recipeItems->isNotEmpty())<span class="ml-1 text-xs text-stone-500">· resep</span>@endif</span></div></td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $typeBadge[$p->type] }}">{{ \App\Models\Product::TYPES[$p->type] }}</span></td>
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
