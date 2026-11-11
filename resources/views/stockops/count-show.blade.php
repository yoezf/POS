<x-app-layout :title="'Hitung stok ' . $count->number">
    @php
        $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ',') ?: '0';
        $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.');
    @endphp
    <div class="grid gap-4 max-w-3xl">
        <p class="text-sm text-stone-600">{{ $count->outlet->name }} · dihitung {{ $count->user->name }}, {{ $count->created_at->format('d/m/Y H:i') }}@if($count->note) · {{ $count->note }}@endif</p>
        <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-600">
                    <tr><th class="px-4 py-3">Barang</th><th class="px-4 py-3 text-right">Sistem</th><th class="px-4 py-3 text-right">Dihitung</th><th class="px-4 py-3 text-right">Selisih</th><th class="px-4 py-3 text-right">Nilai</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($count->items as $i)
                        @php $d = $i->difference(); @endphp
                        <tr>
                            <td class="px-4 py-2">{{ $i->product->name }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $q($i->system_qty) }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $q($i->counted_qty) }} {{ $i->product->unit->name }}</td>
                            <td @class(['px-4 py-2 text-right tabular-nums font-semibold', 'text-red-700' => $d < 0, 'text-emerald-700' => $d > 0, 'text-stone-400' => $d == 0])>{{ $d > 0 ? '+' : '' }}{{ $q($d) }}</td>
                            <td @class(['px-4 py-2 text-right tabular-nums', 'text-red-700' => $d < 0])>{{ $rp($d * $i->cost) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t border-stone-200"><tr><th colspan="4" class="px-4 py-3 text-right">Total nilai selisih</th><th @class(['px-4 py-3 text-right tabular-nums', 'text-red-700' => $count->value_difference < 0])>{{ $rp($count->value_difference) }}</th></tr></tfoot>
            </table>
        </div>
    </div>
</x-app-layout>
