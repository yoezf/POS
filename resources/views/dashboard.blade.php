<x-app-layout title="Dasbor">
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
        $h = now()->hour;
        $greeting = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
        $user = auth()->user();
    @endphp

    <div class="mb-5">
        <p class="text-2xl font-bold tracking-tight">{{ $greeting }}, {{ strtok($user->name, ' ') }}.</p>
        <p class="text-stone-600">
            @isset($today)
                Ringkasan {{ $outletCount > 1 ? "semua outlet ($outletCount)" : 'hari ini' }}, diperbarui {{ now()->format('H:i') }}.
            @else
                Mau mengerjakan apa sekarang?
            @endisset
        </p>
    </div>

    @isset($today)
        @php
            $change = $yesterday > 0 ? ($today['net'] - $yesterday) / $yesterday * 100 : null;
            $tiles = [
                ['Penjualan hari ini', $rp($today['net']), 'banknotes', 'bg-brand-100 text-brand-700'],
                ['Transaksi', number_format($today['count'], 0, ',', '.'), 'receipt-percent', 'bg-telang-100 text-telang-700'],
                ['Rata-rata per transaksi', $rp($today['average']), 'calculator', 'bg-kunyit-100 text-kunyit-700'],
                ['Bulan ini', $rp($month), 'calendar-days', 'bg-pandan-100 text-pandan-700'],
            ];
        @endphp
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            @foreach($tiles as $i => [$label, $value, $tileIcon, $chip])
                <div class="bg-white border border-stone-200 rounded-2xl p-4 flex flex-col gap-3">
                    <div class="flex items-center gap-2">
                        <span class="h-8 w-8 rounded-lg grid place-items-center {{ $chip }}" aria-hidden="true"><x-dynamic-component :component="'heroicon-o-' . $tileIcon" class="h-5 w-5" /></span>
                        <p class="text-sm text-stone-600 leading-tight">{{ $label }}</p>
                    </div>
                    <p class="text-xl sm:text-2xl font-bold tracking-tight tabular-nums">{{ $value }}</p>
                    @if($i === 0 && $change !== null)
                        <p class="text-xs text-stone-500 flex flex-wrap items-center gap-x-1.5 gap-y-1 -mt-1">
                            <span @class(['font-semibold inline-flex items-center gap-1 rounded-full px-2 py-0.5',
                                       'bg-pandan-50 text-pandan-700' => $change >= 0, 'bg-brand-50 text-brand-700' => $change < 0])>
                                <x-dynamic-component :component="'heroicon-s-' . ($change >= 0 ? 'arrow-trending-up' : 'arrow-trending-down')" class="h-3.5 w-3.5" aria-hidden="true" />{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 0) }}%</span>
                            dari kemarin di jam yang sama
                        </p>
                    @endif
                </div>
            @endforeach
        </div>

        @if(!empty($attention) && ($attention['margins']->isNotEmpty() || $attention['deleted'] || $attention['low']))
            <section class="bg-kunyit-50 border border-kunyit-200 rounded-2xl p-4 mb-4" aria-labelledby="attention">
                <h2 id="attention" class="font-semibold flex items-center gap-2 text-kunyit-900"><x-heroicon-o-exclamation-triangle class="h-5 w-5 text-kunyit-600" aria-hidden="true" />Perlu perhatian</h2>
                <ul class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-sm text-stone-800">
                    @foreach($attention['margins'] as $m)
                        <li class="flex gap-2"><x-heroicon-o-scale class="h-4 w-4 mt-0.5 shrink-0 text-kunyit-600" aria-hidden="true" /><span>Margin <strong>{{ $m->name }}</strong> {{ number_format($m->margin, 0) }}%@if($m->dropped) <span class="text-brand-700">(turun dari {{ number_format($m->before, 0) }}%)</span>@endif</span></li>
                    @endforeach
                    @if($attention['deleted'])
                        <li class="flex gap-2"><x-heroicon-o-eye class="h-4 w-4 mt-0.5 shrink-0 text-kunyit-600" aria-hidden="true" /><a href="{{ route('insights.cashiers', ['dari' => today()->format('Y-m-d'), 'sampai' => today()->format('Y-m-d')]) }}" class="underline">{{ $attention['deleted'] }} open bill dihapus hari ini setelah dikirim ke dapur</a></li>
                    @endif
                    @if($attention['low'])
                        <li class="flex gap-2"><x-heroicon-o-clipboard-document-list class="h-4 w-4 mt-0.5 shrink-0 text-kunyit-600" aria-hidden="true" />@can('purchases.manage')<a href="{{ route('insights.shopping') }}" class="underline">{{ $attention['low'] }} bahan perlu dibeli</a>@else<span>{{ $attention['low'] }} bahan perlu dibeli</span>@endcan</li>
                    @endif
                </ul>
            </section>
        @endif

        <div class="grid lg:grid-cols-3 gap-4 mb-4">
            <section class="lg:col-span-2 bg-white border border-stone-200 rounded-2xl p-5" aria-labelledby="chart-daily">
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
                    <h2 id="chart-daily" class="font-semibold">Penjualan 14 hari terakhir</h2>
                    <span class="text-xs text-stone-500 flex items-center gap-1.5"><span class="inline-block h-3 w-3 rounded-sm bar-partial" aria-hidden="true"></span>hari ini, masih berjalan</span>
                </div>
                <x-bar-chart caption="Penjualan bersih per hari, 14 hari terakhir" :bars="$daily->map(fn ($d) => [
                    'label' => $d->day->format('j'),
                    'value' => $d->net,
                    'tip' => $d->day->locale('id')->translatedFormat('D d M') . ': ' . $rp($d->net) . ' · ' . $d->n . ' transaksi',
                    'partial' => $d->day->isToday(),
                ])->all()" />
            </section>

            <section class="bg-white border border-stone-200 rounded-2xl p-5" aria-labelledby="pay-today">
                <h2 id="pay-today" class="font-semibold mb-4">Metode bayar hari ini</h2>
                <x-bar-list tone="bg-telang-500" empty="Belum ada pembayaran hari ini." :rows="$today['methods']->map(fn ($m) => [
                    'label' => $m->label . ' · ' . $m->n . 'x', 'value' => $m->amount, 'text' => $rp($m->amount),
                ])->all()" />
            </section>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">
            <section class="lg:col-span-2 bg-white border border-stone-200 rounded-2xl p-5" aria-labelledby="chart-hours">
                @php
                    $hours = $hourly->keys();
                    $from = min($hours->min() ?? 9, 9);
                    $to = max($hours->max() ?? now()->hour, min(now()->hour, 23));
                    $busiest = $hourly->sortByDesc('n')->keys()->first();
                @endphp
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
                    <h2 id="chart-hours" class="font-semibold">Transaksi per jam hari ini</h2>
                    @if($busiest !== null)<span class="text-xs text-stone-500">Paling ramai jam {{ sprintf('%02d.00', $busiest) }}</span>@endif
                </div>
                <x-bar-chart tone="bg-kunyit-400" height="h-36" whole caption="Jumlah transaksi per jam hari ini"
                    :format="fn ($v) => (string) round($v)"
                    :bars="collect(range($from, $to))->map(fn ($hr) => [
                        'label' => sprintf('%02d', $hr),
                        'value' => $hourly[$hr]->n ?? 0,
                        'tip' => sprintf('%02d.00', $hr) . ': ' . ($hourly[$hr]->n ?? 0) . ' transaksi · ' . $rp($hourly[$hr]->net ?? 0),
                    ])->all()" />
            </section>

            <section class="bg-white border border-stone-200 rounded-2xl p-5" aria-labelledby="top-today">
                <div class="flex justify-between items-baseline mb-4">
                    <h2 id="top-today" class="font-semibold">Terlaris hari ini</h2>
                    @if(\App\Support\Plan::has('reports'))
                        <a href="{{ route('reports.items', ['dari' => today()->format('Y-m-d'), 'sampai' => today()->format('Y-m-d')]) }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat semua</a>
                    @endif
                </div>
                <x-bar-list tone="bg-pandan-500" empty="Belum ada penjualan hari ini." :rows="$top->map(fn ($i) => [
                    'label' => $i->name, 'value' => $i->qty, 'text' => $qty($i->qty) . ' terjual',
                ])->all()" />
            </section>
        </div>
    @else
        {{-- Staff without reports: big buttons for what they do here. --}}
        @php
            $actions = array_filter([
                $user->can('pos.sell') ? ['Kasir', 'Mulai jualan', 'pos.show', 'shopping-cart', 'bg-brand-600 text-white'] : null,
                $user->can('shift.manage') ? ['Shift', 'Buka atau tutup shift', 'shift.show', 'clock', 'bg-white text-stone-900'] : null,
                $user->can('kitchen.view') && \App\Support\Plan::has('kitchen') ? ['Layar Dapur', 'Pesanan yang harus dibuat', 'kitchen.show', 'fire', 'bg-white text-stone-900'] : null,
                $user->can('stock.count') && \App\Support\Plan::has('stock_ops') ? ['Hitung stok', 'Hitung barang di tempat', 'counts.create', 'clipboard-document-check', 'bg-white text-stone-900'] : null,
                $user->can('purchases.manage') && \App\Support\Plan::has('purchases') ? ['Pembelian', 'Catat belanja bahan', 'purchases.create', 'shopping-bag', 'bg-white text-stone-900'] : null,
                ['Panduan', 'Cara memakai sistem', 'help', 'book-open', 'bg-white text-stone-900'],
            ]);
        @endphp
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 max-w-4xl">
            @foreach($actions as [$label, $hint, $route, $actionIcon, $look])
                <a href="{{ route($route) }}" class="group flex items-center gap-4 rounded-2xl border border-stone-200 p-5 {{ $look }} hover:shadow-md transition-shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="h-12 w-12 shrink-0 rounded-xl grid place-items-center {{ str_contains($look, 'bg-brand') ? 'bg-white/15' : 'bg-brand-50 text-brand-700' }}" aria-hidden="true">
                        <x-dynamic-component :component="'heroicon-o-' . $actionIcon" class="h-6 w-6" />
                    </span>
                    <span><span class="block font-semibold text-lg">{{ $label }}</span><span class="block text-sm opacity-75">{{ $hint }}</span></span>
                </a>
            @endforeach
        </div>
    @endisset
</x-app-layout>
