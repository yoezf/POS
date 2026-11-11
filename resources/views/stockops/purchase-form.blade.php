<x-app-layout title="Catat pembelian">
    <form method="POST" action="{{ route('purchases.store') }}" x-data="lines(@js($items), @js($units), @js(old('lines', [])), true)"
          class="grid gap-6 max-w-4xl">
        @csrf
        <input type="hidden" name="outlet" value="{{ $outlet->id }}">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 grid sm:grid-cols-3 gap-4">
            <div>
                <p class="text-xs text-stone-600">Masuk ke outlet</p>
                <p class="font-semibold mt-1">{{ $outlet->name }}</p>
            </div>
            <div>
                <x-input-label for="supplier_id" value="Supplier" />
                <select id="supplier_id" name="supplier_id" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Tanpa supplier / pasar</option>
                    @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected((string) old('supplier_id') === (string) $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <x-input-label for="purchased_on" value="Tanggal beli *" />
                <x-text-input id="purchased_on" name="purchased_on" type="date" class="mt-1 block w-full" required :value="old('purchased_on', now()->format('Y-m-d'))" max="{{ now()->format('Y-m-d') }}" />
            </div>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3" aria-labelledby="items-title">
            <h2 id="items-title" class="font-semibold">Barang yang dibeli</h2>
            <p class="text-sm text-stone-600">Harga per satuan yang dipilih. Harga beli terbaru otomatis menjadi HPP barang itu.</p>
            <template x-for="(row, i) in rows" :key="row.key">
                <div class="flex flex-wrap items-end gap-2 border-b border-stone-100 pb-3">
                    <div class="flex-1 min-w-48">
                        <label class="text-xs text-stone-600" :for="'p-' + i">Barang</label>
                        <select :id="'p-' + i" :name="'lines[' + i + '][product_id]'" x-model.number="row.product_id" @change="picked(row)" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Pilih barang...</option>
                            <template x-for="it in items" :key="it.id"><option :value="it.id" x-text="it.name + ' (' + it.unitName + ')'" :selected="it.id === Number(row.product_id)"></option></template>
                        </select>
                    </div>
                    <div class="w-24">
                        <label class="text-xs text-stone-600" :for="'q-' + i">Jumlah</label>
                        <input :id="'q-' + i" type="number" step="any" min="0" inputmode="decimal" :name="'lines[' + i + '][qty]'" x-model="row.qty" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div class="w-24">
                        <label class="text-xs text-stone-600" :for="'u-' + i">Satuan</label>
                        <select :id="'u-' + i" :name="'lines[' + i + '][unit_id]'" x-model.number="row.unit_id" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                            <template x-for="u in unitsFor(row)" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id === Number(row.unit_id)"></option></template>
                        </select>
                    </div>
                    <div class="w-32">
                        <label class="text-xs text-stone-600" :for="'h-' + i">Harga / satuan</label>
                        <input :id="'h-' + i" type="number" step="any" min="0" inputmode="decimal" :name="'lines[' + i + '][price]'" x-model="row.price" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div class="w-28 text-right pb-2 tabular-nums text-sm" x-text="money(lineTotal(row))"></div>
                    <button type="button" @click="remove(i)" class="pb-2 text-sm text-red-700 hover:underline" :aria-label="'Hapus baris ' + (i + 1)">Hapus</button>
                </div>
            </template>
            <div class="flex flex-wrap justify-between items-center gap-3">
                <button type="button" @click="add()" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah barang</button>
                <p class="text-lg font-bold">Total <span class="tabular-nums" x-text="money(total)"></span></p>
            </div>
        </section>

        <div>
            <x-input-label for="note" value="Catatan (opsional)" />
            <x-text-input id="note" name="note" class="mt-1 block w-full max-w-xl" maxlength="255" :value="old('note')" placeholder="mis. nomor nota supplier" />
        </div>
        <div class="flex gap-3">
            <x-primary-button class="py-3">Simpan pembelian</x-primary-button>
            <a href="{{ route('purchases.index', ['outlet' => $outlet->id]) }}" class="px-4 py-3 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
