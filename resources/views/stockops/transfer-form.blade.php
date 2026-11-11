<x-app-layout title="Kirim barang">
    <div class="mb-4">@include('stockops._outlet')</div>
    @if($destinations->isEmpty())
        <p class="bg-amber-50 text-amber-900 rounded-lg px-4 py-3 text-sm max-w-xl">Belum ada outlet tujuan. Tambahkan outlet kedua dulu di menu Outlet.</p>
    @else
    <form method="POST" action="{{ route('transfers.store') }}" x-data="lines(@js($items), @js($units), @js(old('lines', [])), false)" class="grid gap-6 max-w-3xl">
        @csrf
        <input type="hidden" name="outlet" value="{{ $outlet->id }}">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 grid sm:grid-cols-2 gap-4">
            <div>
                <p class="text-xs text-stone-600">Dari</p>
                <p class="font-semibold mt-1">{{ $outlet->name }}</p>
            </div>
            <div>
                <x-input-label for="to_outlet_id" value="Ke outlet *" />
                <select id="to_outlet_id" name="to_outlet_id" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    @foreach($destinations as $d)<option value="{{ $d->id }}" @selected((string) old('to_outlet_id') === (string) $d->id)>{{ $d->name }}</option>@endforeach
                </select>
            </div>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3" aria-labelledby="items-title">
            <h2 id="items-title" class="font-semibold">Barang yang dikirim</h2>
            <template x-for="(row, i) in rows" :key="row.key">
                <div class="flex flex-wrap items-end gap-2 border-b border-stone-100 pb-3">
                    <div class="flex-1 min-w-48">
                        <label class="text-xs text-stone-600" :for="'p-' + i">Barang</label>
                        <select :id="'p-' + i" :name="'lines[' + i + '][product_id]'" x-model.number="row.product_id" @change="picked(row)" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Pilih barang...</option>
                            <template x-for="it in items" :key="it.id"><option :value="it.id" x-text="it.name" :selected="it.id === Number(row.product_id)"></option></template>
                        </select>
                    </div>
                    <div class="w-28">
                        <label class="text-xs text-stone-600" :for="'q-' + i">Jumlah</label>
                        <input :id="'q-' + i" type="number" step="any" min="0" inputmode="decimal" :name="'lines[' + i + '][qty]'" x-model="row.qty" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div class="w-16 pb-2 text-sm text-stone-600" x-text="item(row)?.unitName ?? ''"></div>
                    <button type="button" @click="remove(i)" class="pb-2 text-sm text-red-700 hover:underline" :aria-label="'Hapus baris ' + (i + 1)">Hapus</button>
                </div>
            </template>
            <button type="button" @click="add()" class="inline-flex items-center gap-1 text-sm font-semibold text-brand-700 hover:underline"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah barang</button>
        </section>

        <div>
            <x-input-label for="note" value="Catatan (opsional)" />
            <x-text-input id="note" name="note" class="mt-1 block w-full" maxlength="255" :value="old('note')" placeholder="mis. dibawa kurir pagi" />
        </div>
        <div class="flex gap-3">
            <x-primary-button class="py-3">Kirim</x-primary-button>
            <a href="{{ route('transfers.index') }}" class="px-4 py-3 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
    @endif
</x-app-layout>
