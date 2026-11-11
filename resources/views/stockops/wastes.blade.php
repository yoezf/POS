<x-app-layout title="Barang keluar">
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ',');
    @endphp
    <div class="flex flex-wrap items-end gap-3 mb-4">
        @include('stockops._outlet', ['keep' => ['bulan' => $month]])
        <form method="GET" class="flex items-end gap-2">
            <input type="hidden" name="outlet" value="{{ $outlet->id }}">
            <div>
                <label for="bulan" class="text-xs text-stone-600">Bulan</label>
                <x-text-input id="bulan" name="bulan" type="month" class="mt-1 block" :value="$month" onchange="this.form.submit()" />
            </div>
        </form>
    </div>

    <form method="POST" action="{{ route('wastes.store') }}" x-data="lines(@js($items), @js($units), [], false)"
          class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 mb-6 max-w-4xl space-y-3">
        @csrf
        <input type="hidden" name="outlet" value="{{ $outlet->id }}">
        <h2 class="font-semibold">Catat barang keluar</h2>
        <p class="text-sm text-stone-600">Untuk barang yang keluar tanpa terjual: rusak, basi, tumpah, dicicip. Menu yang punya resep mengurangi bahan-bahannya.</p>
        <div class="flex flex-wrap items-end gap-2">
            <div class="flex-1 min-w-48">
                <label for="w-product" class="text-xs text-stone-600">Barang / menu</label>
                <select id="w-product" name="product_id" x-model.number="rows[0].product_id" @change="picked(rows[0])" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Pilih...</option>
                    <template x-for="it in items" :key="it.id"><option :value="it.id" x-text="it.name"></option></template>
                </select>
            </div>
            <div class="w-24">
                <label for="w-qty" class="text-xs text-stone-600">Jumlah</label>
                <input id="w-qty" name="qty" type="number" step="any" min="0" inputmode="decimal" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
            </div>
            <div class="w-24">
                <label for="w-unit" class="text-xs text-stone-600">Satuan</label>
                <select id="w-unit" name="unit_id" x-model.number="rows[0].unit_id" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <template x-for="u in unitsFor(rows[0])" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id === Number(rows[0].unit_id)"></option></template>
                </select>
            </div>
            <div class="w-44">
                <label for="w-reason" class="text-xs text-stone-600">Alasan</label>
                <select id="w-reason" name="reason" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    @foreach(\App\Models\Waste::REASONS as $k => $label)<option value="{{ $k }}">{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="flex-1 min-w-40">
                <label for="w-note" class="text-xs text-stone-600">Catatan</label>
                <input id="w-note" name="note" maxlength="255" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
            </div>
            <x-primary-button>Catat</x-primary-button>
        </div>
    </form>

    <p class="text-sm text-stone-600 mb-3">{{ $wastes->count() }} catatan · nilai {{ $rp($wastes->sum('value')) }}</p>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Barang</th><th class="px-4 py-3 text-right">Jumlah</th><th class="px-4 py-3">Alasan</th><th class="px-4 py-3">Oleh</th><th class="px-4 py-3 text-right">Nilai</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($wastes as $w)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $w->created_at->format('d/m H:i') }}</td>
                        <td class="px-4 py-3">{{ $w->product->name }}@if($w->note)<span class="block text-xs text-stone-500">{{ $w->note }}</span>@endif</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $q($w->qty) }} {{ $w->product->unit->name }}</td>
                        <td class="px-4 py-3">{{ \App\Models\Waste::REASONS[$w->reason] ?? $w->reason }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $w->user->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $rp($w->value) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">Belum ada barang keluar di bulan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
