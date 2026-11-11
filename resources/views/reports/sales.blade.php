<x-app-layout title="Laporan penjualan">
    @php $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.'); @endphp
    @include('reports._filter')

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
        @foreach([
            ['Penjualan bersih', $rp($r['net']), 'banknotes', 'bg-brand-100 text-brand-700'],
            ['Transaksi', number_format($r['count'], 0, ',', '.'), 'receipt-percent', 'bg-telang-100 text-telang-700'],
            ['Rata-rata per transaksi', $rp($r['average']), 'calculator', 'bg-kunyit-100 text-kunyit-700'],
            ['Diskon diberikan', $rp($r['discount']), 'tag', 'bg-pandan-100 text-pandan-700'],
        ] as [$label, $value, $tileIcon, $chip])
            <div class="bg-white border border-stone-100 rounded-3xl shadow-card p-4 flex flex-col gap-3">
                <div class="flex items-center gap-2">
                    <span class="h-8 w-8 rounded-lg grid place-items-center {{ $chip }}" aria-hidden="true"><x-dynamic-component :component="'heroicon-o-' . $tileIcon" class="h-5 w-5" /></span>
                    <p class="text-sm text-stone-600 leading-tight">{{ $label }}</p>
                </div>
                <p class="text-xl font-bold tracking-tight tabular-nums">{{ $value }}</p>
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
        <section class="lg:col-span-2 bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto" aria-labelledby="per-day">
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
                            <td class="px-4 py-2" aria-hidden="true"><div class="h-2 rounded bg-telang-500" style="width: {{ round($d->net / $max * 100, 1) }}%"></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-6 text-center text-stone-500">Belum ada penjualan di rentang ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-4" aria-labelledby="per-method">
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
