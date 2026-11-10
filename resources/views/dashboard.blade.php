<x-app-layout title="Dasbor">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <div class="bg-white border border-stone-200 rounded-xl p-6 mb-4">
        <p class="text-lg font-semibold">Halo, {{ auth()->user()->name }}.</p>
        <p class="text-stone-600 mt-1">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
    </div>
    @isset($today)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            <div class="bg-white border border-stone-200 rounded-xl p-4">
                <p class="text-xs text-stone-600">Penjualan hari ini</p>
                <p class="text-xl font-bold mt-1 tabular-nums">{{ $rp($today['net']) }}</p>
                @if($yesterday > 0)
                    @php $change = ($today['net'] - $yesterday) / $yesterday * 100; @endphp
                    <p @class(['text-xs mt-1', 'text-emerald-700' => $change >= 0, 'text-red-700' => $change < 0])>{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 0) }}% dari kemarin di jam yang sama</p>
                @endif
            </div>
            <div class="bg-white border border-stone-200 rounded-xl p-4">
                <p class="text-xs text-stone-600">Transaksi</p>
                <p class="text-xl font-bold mt-1 tabular-nums">{{ $today['count'] }}</p>
            </div>
            <div class="bg-white border border-stone-200 rounded-xl p-4">
                <p class="text-xs text-stone-600">Rata-rata per transaksi</p>
                <p class="text-xl font-bold mt-1 tabular-nums">{{ $rp($today['average']) }}</p>
            </div>
            <div class="bg-white border border-stone-200 rounded-xl p-4">
                <p class="text-xs text-stone-600">Bulan ini</p>
                <p class="text-xl font-bold mt-1 tabular-nums">{{ $rp($month) }}</p>
            </div>
        </div>
        @if(!empty($attention) && ($attention['margins']->isNotEmpty() || $attention['deleted'] || $attention['low']))
            <section class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-4 max-w-xl" aria-labelledby="attention">
                <h2 id="attention" class="font-semibold flex items-center gap-2"><x-heroicon-o-exclamation-triangle class="h-5 w-5 text-amber-700" aria-hidden="true" />Perlu perhatian</h2>
                <ul class="mt-2 space-y-1 text-sm">
                    @foreach($attention['margins'] as $m)
                        <li>Margin <strong>{{ $m->name }}</strong> {{ number_format($m->margin, 0) }}%@if($m->dropped) <span class="text-red-700">(turun dari {{ number_format($m->before, 0) }}%)</span>@endif</li>
                    @endforeach
                    @if($attention['deleted'])<li><a href="{{ route('insights.cashiers', ['dari' => today()->format('Y-m-d'), 'sampai' => today()->format('Y-m-d')]) }}" class="underline">{{ $attention['deleted'] }} open bill dihapus hari ini setelah dikirim ke dapur</a></li>@endif
                    @if($attention['low'])<li>@can('purchases.manage')<a href="{{ route('insights.shopping') }}" class="underline">{{ $attention['low'] }} bahan perlu dibeli</a>@else{{ $attention['low'] }} bahan perlu dibeli @endcan</li>@endif
                </ul>
            </section>
        @endif
        <section class="bg-white border border-stone-200 rounded-xl p-4 max-w-xl" aria-labelledby="top-today">
            <div class="flex justify-between items-center">
                <h2 id="top-today" class="font-semibold">Terlaris hari ini</h2>
                <a href="{{ route('reports.items', ['dari' => today()->format('Y-m-d'), 'sampai' => today()->format('Y-m-d')]) }}" class="text-sm text-brand-700 hover:underline">Lihat semua</a>
            </div>
            <ol class="mt-2 divide-y divide-stone-100 text-sm">
                @forelse($top as $i)
                    <li class="flex justify-between py-2"><span>{{ $i->name }}</span><span class="tabular-nums text-stone-600">{{ rtrim(rtrim(number_format($i->qty, 3, ',', '.'), '0'), ',') }} terjual</span></li>
                @empty
                    <li class="py-2 text-stone-500">Belum ada penjualan hari ini.</li>
                @endforelse
            </ol>
        </section>
    @endisset
</x-app-layout>
