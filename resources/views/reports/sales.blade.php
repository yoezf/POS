<x-app-layout title="Laporan penjualan">
    @php $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.'); @endphp
    @include('reports._filter')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        @foreach([['Penjualan bersih', $rp($r['net'])], ['Transaksi', number_format($r['count'], 0, ',', '.')], ['Rata-rata per transaksi', $rp($r['average'])], ['Diskon diberikan', $rp($r['discount'])]] as [$label, $value])
            <div class="bg-white border border-stone-200 rounded-xl p-4">
                <p class="text-xs text-stone-600">{{ $label }}</p>
                <p class="text-xl font-bold mt-1 tabular-nums">{{ $value }}</p>
            </div>
        @endforeach
    </div>
    @if($r['tax'] > 0 || $r['service'] > 0)
        <p class="text-sm text-stone-600 mb-2">Penjualan bersih sudah termasuk service {{ $rp($r['service']) }} dan tidak termasuk pajak. Pajak yang dipungut untuk disetor: <strong>{{ $rp($r['tax']) }}</strong>.</p>
    @endif
    @if($r['voidCount'])
        <p class="text-sm text-stone-600 mb-4">{{ $r['voidCount'] }} penjualan dibatalkan ({{ $rp($r['voidTotal']) }}), tidak dihitung.</p>
    @endif

    <div class="grid lg:grid-cols-3 gap-4">
        <section class="lg:col-span-2 bg-white border border-stone-200 rounded-xl overflow-x-auto" aria-labelledby="per-day">
            <h2 id="per-day" class="font-semibold px-4 pt-4">Per hari</h2>
            @php $max = max(1, $r['days']->max('net') ?? 1); @endphp
            <table class="w-full text-sm mt-2">
                <thead class="text-left text-stone-600"><tr><th class="px-4 py-2">Tanggal</th><th class="px-4 py-2 text-right">Transaksi</th><th class="px-4 py-2 text-right">Penjualan</th><th class="px-4 py-2 w-1/3"><span class="sr-only">Grafik</span></th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($r['days'] as $d)
                        <tr>
                            <td class="px-4 py-2 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($d->day)->locale('id')->translatedFormat('D, d M') }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $d->n }}</td>
                            <td class="px-4 py-2 text-right tabular-nums">{{ $rp($d->net) }}</td>
                            <td class="px-4 py-2" aria-hidden="true"><div class="h-2 rounded bg-brand-600" style="width: {{ round($d->net / $max * 100, 1) }}%"></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-stone-500">Belum ada penjualan di rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <section class="bg-white border border-stone-200 rounded-xl p-4" aria-labelledby="per-method">
            <h2 id="per-method" class="font-semibold">Per metode bayar</h2>
            <ul class="mt-2 divide-y divide-stone-100 text-sm">
                @forelse($r['methods'] as $m)
                    <li class="flex justify-between py-2"><span>{{ $m->label }} <span class="text-xs text-stone-500">{{ $m->n }}x</span></span><span class="tabular-nums">{{ $rp($m->amount) }}</span></li>
                @empty
                    <li class="py-2 text-stone-500">-</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-app-layout>
