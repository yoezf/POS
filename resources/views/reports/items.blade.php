<x-app-layout title="Menu terlaris">
    @php
        $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.');
        $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ',');
    @endphp
    @include('reports._filter')
    <p class="text-sm text-stone-600 mb-3">Diurutkan dari yang paling banyak terjual. Nilai penjualan sebelum diskon nota.</p>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3 w-10">#</th><th class="px-4 py-3">Produk</th><th class="px-4 py-3 text-right">Terjual</th><th class="px-4 py-3 text-right">Penjualan</th><th class="px-4 py-3 text-right">HPP</th><th class="px-4 py-3 text-right">Laba kotor</th><th class="px-4 py-3 text-right">Margin</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($items as $n => $i)
                    <tr>
                        <td class="px-4 py-2 text-stone-500 tabular-nums">{{ $n + 1 }}</td>
                        <td class="px-4 py-2">{{ $i->name }} <span class="text-xs text-stone-500">{{ $i->topping ? 'topping' : $i->category }}</span></td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $q($i->qty) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $rp($i->revenue) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums text-stone-600">{{ $rp($i->cost) }}</td>
                        <td @class(['px-4 py-2 text-right tabular-nums', 'text-red-700' => $i->profit < 0])>{{ $rp($i->profit) }}</td>
                        <td class="px-4 py-2 text-right tabular-nums">{{ $i->revenue > 0 ? number_format($i->profit / $i->revenue * 100, 0) . '%' : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-stone-500">Belum ada penjualan di rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
