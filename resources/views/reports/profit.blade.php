<x-app-layout title="Laba rugi">
    @php $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.'); @endphp
    @include('reports._filter')
    <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 max-w-2xl" aria-label="Laba rugi">
        <dl class="divide-y divide-stone-100 text-sm">
            <div class="flex justify-between py-2"><dt>Penjualan bersih <span class="block text-xs text-stone-500">setelah diskon, termasuk service, tanpa pajak dan yang dibatalkan</span></dt><dd class="tabular-nums">{{ $rp($p['net']) }}</dd></div>
            <div class="flex justify-between py-2"><dt>HPP yang terjual <span class="block text-xs text-stone-500">dari resep dan harga beli saat dijual</span></dt><dd class="tabular-nums text-red-700">{{ $rp(-$p['hpp']) }}</dd></div>
            <div class="flex justify-between py-2 font-semibold"><dt>Laba kotor <span class="font-normal text-xs text-stone-500">({{ number_format($p['grossMargin'], 1, ',', '.') }}%)</span></dt><dd class="tabular-nums">{{ $rp($p['gross']) }}</dd></div>
            <div class="flex justify-between py-2"><dt>Barang keluar <span class="block text-xs text-stone-500">rusak, basi, tumpah, dicicip</span></dt><dd class="tabular-nums text-red-700">{{ $rp(-$p['waste']) }}</dd></div>
            <div class="flex justify-between py-2"><dt>Selisih hitung stok <span class="block text-xs text-stone-500">minus berarti barang hilang</span></dt><dd @class(['tabular-nums', 'text-red-700' => $p['countDiff'] < 0])>{{ $rp($p['countDiff']) }}</dd></div>
            <div class="flex justify-between py-3 text-lg font-bold"><dt>Laba <span class="font-normal text-sm text-stone-500">({{ number_format($p['margin'], 1, ',', '.') }}%)</span></dt><dd @class(['tabular-nums', 'text-red-700' => $p['profit'] < 0, 'text-emerald-700' => $p['profit'] >= 0])>{{ $rp($p['profit']) }}</dd></div>
        </dl>
        <p class="mt-3 text-xs text-stone-500">Belum termasuk biaya operasional seperti sewa, gaji, listrik.@if($p['tax'] > 0) Pajak yang dipungut {{ $rp($p['tax']) }} bukan pendapatan, disetor ke pemda.@endif</p>
    </section>
</x-app-layout>
