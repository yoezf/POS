<x-app-layout title="Dasbor">
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $qty = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',');
        $jt = fn ($v) => 'Rp' . rtrim(rtrim(number_format($v / 1e6, 1, ',', '.'), '0'), ',') . ' jt';
        $h = now()->hour;
        $greeting = $h < 11 ? 'Selamat pagi' : ($h < 15 ? 'Selamat siang' : ($h < 18 ? 'Selamat sore' : 'Selamat malam'));
        $user = auth()->user();
    @endphp

    <div class="mb-5">
        <p class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $greeting }}, {{ strtok($user->name, ' ') }}.</p>
        <p class="text-stone-600">
            @isset($today)
                Ini ringkasan {{ $outletCount > 1 ? "semua outlet ($outletCount)" : 'usaha Anda' }} hari ini, diperbarui {{ now()->format('H:i') }}.
            @else
                Mau mengerjakan apa sekarang?
            @endisset
        </p>
    </div>

    @isset($today)
        @php
            $change = $yesterday > 0 ? ($today['net'] - $yesterday) / $yesterday * 100 : null;
            $sNet = $daily->pluck('net')->all();
            $sCount = $daily->pluck('n')->all();
            $sAvg = $daily->map(fn ($d) => $d->n ? $d->net / $d->n : 0)->all();

            // Bars: solid when a finished day reached the average, pale when under it, hatched for today (still running).
            $d7 = $daily->slice(-7)->values();
            $avgOf = fn ($days) => (float) ($days->filter(fn ($d) => !$d->day->isToday() && $d->n > 0)->avg('net') ?? 0);
            $barsOf = fn ($days, $avg) => $days->map(fn ($d) => [
                'label' => $d->day->format('j'), 'value' => $d->net, 'partial' => $d->day->isToday(),
                'hi' => !$d->day->isToday() && $d->net >= $avg,
                'tip' => $d->day->locale('id')->translatedFormat('D d M') . ': ' . $rp($d->net) . ' · ' . $d->n . ' transaksi',
            ])->all();
            $avg14 = $avgOf($daily); $avg7 = $avgOf($d7);
        @endphp

        {{-- Stat cards: icon, number, 14-day trend --}}
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 mb-4">
            <div class="bg-white rounded-3xl shadow-card p-4 sm:p-5 flex flex-col gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="h-9 w-9 shrink-0 rounded-full bg-brand-100 text-brand-700 grid place-items-center" aria-hidden="true"><x-heroicon-o-banknotes class="h-5 w-5" /></span>
                    <p class="text-sm text-stone-600 leading-tight">Penjualan hari ini</p>
                </div>
                <p class="text-xl sm:text-2xl font-extrabold tracking-tight tabular-nums">{{ $rp($today['net']) }}</p>
                @if($change !== null)
                    <p class="text-xs text-stone-500 flex flex-wrap items-center gap-x-1.5 gap-y-1">
                        <span @class(['font-bold inline-flex items-center gap-1 rounded-full px-2 py-0.5', 'bg-pandan-50 text-pandan-700' => $change >= 0, 'bg-cabai-50 text-cabai-700' => $change < 0])>
                            <x-dynamic-component :component="'heroicon-s-' . ($change >= 0 ? 'arrow-trending-up' : 'arrow-trending-down')" class="h-3.5 w-3.5" aria-hidden="true" />{{ $change >= 0 ? '+' : '' }}{{ number_format($change, 0) }}%</span>
                        dari kemarin di jam yang sama
                    </p>
                @endif
                <x-sparkline :values="$sNet" stroke="#2d7a5e" class="mt-auto" />
            </div>
            <div class="bg-white rounded-3xl shadow-card p-4 sm:p-5 flex flex-col gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="h-9 w-9 shrink-0 rounded-full bg-telang-100 text-telang-700 grid place-items-center" aria-hidden="true"><x-heroicon-o-receipt-percent class="h-5 w-5" /></span>
                    <p class="text-sm text-stone-600 leading-tight">Transaksi</p>
                </div>
                <p class="text-xl sm:text-2xl font-extrabold tracking-tight tabular-nums">{{ number_format($today['count'], 0, ',', '.') }}</p>
                <p class="text-xs text-stone-500">hari ini, {{ $today['voidCount'] ? $today['voidCount'] . ' dibatalkan' : 'tanpa pembatalan' }}</p>
                <x-sparkline :values="$sCount" stroke="#6a69c2" class="mt-auto" />
            </div>
            <div class="bg-white rounded-3xl shadow-card p-4 sm:p-5 flex flex-col gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="h-9 w-9 shrink-0 rounded-full bg-kunyit-100 text-kunyit-700 grid place-items-center" aria-hidden="true"><x-heroicon-o-calculator class="h-5 w-5" /></span>
                    <p class="text-sm text-stone-600 leading-tight">Rata-rata per transaksi</p>
                </div>
                <p class="text-xl sm:text-2xl font-extrabold tracking-tight tabular-nums">{{ $rp($today['average']) }}</p>
                <p class="text-xs text-stone-500">dari penjualan hari ini</p>
                <x-sparkline :values="$sAvg" stroke="#e0901a" class="mt-auto" />
            </div>
            <div class="bg-brand-700 text-white rounded-3xl shadow-card p-4 sm:p-5 flex flex-col gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="h-9 w-9 shrink-0 rounded-full bg-white/15 grid place-items-center" aria-hidden="true"><x-heroicon-o-calendar-days class="h-5 w-5" /></span>
                    <p class="text-sm text-white/85 leading-tight">Bulan ini</p>
                </div>
                <p class="text-xl sm:text-2xl font-extrabold tracking-tight tabular-nums">{{ $rp($month) }}</p>
                <p class="text-xs text-white/75">{{ now()->locale('id')->translatedFormat('F Y') }}</p>
                <x-sparkline :values="$sNet" stroke="#ffffff" class="mt-auto" />
            </div>
        </div>

        @if(!empty($attention) && ($attention['margins']->isNotEmpty() || $attention['deleted'] || $attention['low']))
            <section class="bg-kunyit-50 border border-kunyit-200 rounded-3xl p-4 sm:p-5 mb-4" aria-labelledby="attention">
                <h2 id="attention" class="font-bold flex items-center gap-2 text-kunyit-900"><x-heroicon-o-exclamation-triangle class="h-5 w-5 text-kunyit-600" aria-hidden="true" />Perlu perhatian</h2>
                <ul class="mt-2 grid sm:grid-cols-2 gap-x-6 gap-y-1.5 text-sm text-stone-800">
                    @foreach($attention['margins'] as $m)
                        <li class="flex gap-2"><x-heroicon-o-scale class="h-4 w-4 mt-0.5 shrink-0 text-kunyit-600" aria-hidden="true" /><span>Margin <strong>{{ $m->name }}</strong> {{ number_format($m->margin, 0) }}%@if($m->dropped) <span class="text-cabai-700">(turun dari {{ number_format($m->before, 0) }}%)</span>@endif</span></li>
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
            {{-- Sales per day, with a 7/14 day switch --}}
            <section class="lg:col-span-2 bg-white rounded-3xl shadow-card p-5 sm:p-6" aria-labelledby="chart-daily" x-data="{ r: 14 }">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-1">
                    <h2 id="chart-daily" class="font-bold text-lg">Penjualan harian</h2>
                    <div class="inline-flex rounded-full bg-brand-50 p-1 text-xs font-bold" role="group" aria-label="Rentang hari">
                        <button type="button" @click="r = 7" :aria-pressed="r === 7" :class="r === 7 ? 'bg-brand-700 text-white' : 'text-brand-800 hover:bg-brand-100'" class="rounded-full px-3.5 py-1.5 transition-colors">7 hari</button>
                        <button type="button" @click="r = 14" :aria-pressed="r === 14" :class="r === 14 ? 'bg-brand-700 text-white' : 'text-brand-800 hover:bg-brand-100'" class="rounded-full px-3.5 py-1.5 transition-colors">14 hari</button>
                    </div>
                </div>
                <p class="text-xs text-stone-500 flex flex-wrap items-center gap-x-4 gap-y-1 mb-6">
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-brand-600" aria-hidden="true"></span>di atas rata-rata</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-brand-100" aria-hidden="true"></span>di bawah rata-rata</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bar-partial" aria-hidden="true"></span>hari ini, masih berjalan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-4 border-t-2 border-dashed border-kunyit-400" aria-hidden="true"></span>rata-rata hari selesai</span>
                </p>
                <div x-show="r === 14"><x-bar-chart caption="Penjualan bersih per hari, 14 hari terakhir" :avg="$avg14" :avgLabel="'rata-rata ' . $jt($avg14)" :bars="$barsOf($daily, $avg14)" /></div>
                <div x-show="r === 7" x-cloak><x-bar-chart caption="Penjualan bersih per hari, 7 hari terakhir" :avg="$avg7" :avgLabel="'rata-rata ' . $jt($avg7)" :bars="$barsOf($d7, $avg7)" /></div>
            </section>

            {{-- Payment methods as a donut --}}
            <section class="bg-white rounded-3xl shadow-card p-5 sm:p-6" aria-labelledby="pay-today">
                <h2 id="pay-today" class="font-bold text-lg mb-5">Metode bayar hari ini</h2>
                <x-donut caption="transaksi" :center="$today['count']" empty="Belum ada pembayaran hari ini." stack
                    :segments="$today['methods']->map(fn ($m) => ['label' => $m->label . ' · ' . $m->n . 'x', 'value' => $m->amount, 'text' => $rp($m->amount)])->all()" />
            </section>
        </div>

        <div class="grid lg:grid-cols-3 gap-4">
            <section class="lg:col-span-2 bg-white rounded-3xl shadow-card p-5 sm:p-6" aria-labelledby="chart-hours">
                @php
                    $hours = $hourly->keys();
                    $from = min($hours->min() ?? 9, 9);
                    $to = max($hours->max() ?? now()->hour, min(now()->hour, 23));
                    $busiest = $hourly->sortByDesc('n')->keys()->first();
                @endphp
                <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
                    <h2 id="chart-hours" class="font-bold text-lg">Transaksi per jam hari ini</h2>
                    @if($busiest !== null)<span class="text-xs font-semibold rounded-full bg-kunyit-100 text-kunyit-800 px-3 py-1">Paling ramai jam {{ sprintf('%02d.00', $busiest) }}</span>@endif
                </div>
                <x-line-chart color="#2d7a5e" :height="250" caption="Jumlah transaksi per jam hari ini"
                    :points="collect(range($from, $to))->map(fn ($hr) => [
                        'label' => sprintf('%02d', $hr), 'value' => $hourly[$hr]->n ?? 0,
                        'tip' => sprintf('%02d.00', $hr) . ': ' . ($hourly[$hr]->n ?? 0) . ' transaksi · ' . $rp($hourly[$hr]->net ?? 0),
                    ])->all()" />
            </section>

            <div class="grid gap-4 content-start">
                @if($monthProfit)
                    <section class="bg-white rounded-3xl shadow-card p-5 sm:p-6" aria-labelledby="gm">
                        <h2 id="gm" class="font-bold text-lg mb-3">Margin bulan ini</h2>
                        <div class="flex items-center gap-4">
                            <x-gauge :percent="$monthProfit['grossMargin']" label="Margin laba kotor bulan ini" color="#2d7a5e" />
                            <div class="text-sm space-y-1">
                                <p class="text-stone-600">Laba kotor</p>
                                <p class="text-lg font-extrabold tabular-nums">{{ $rp($monthProfit['gross']) }}</p>
                                <p class="text-xs text-stone-500">dari penjualan bersih {{ $rp($monthProfit['net']) }}</p>
                            </div>
                        </div>
                    </section>
                @endif
                <section class="bg-white rounded-3xl shadow-card p-5 sm:p-6" aria-labelledby="top-today">
                    <div class="flex justify-between items-baseline mb-3">
                        <h2 id="top-today" class="font-bold text-lg">Terlaris hari ini</h2>
                        @if(\App\Support\Plan::has('reports'))
                            <a href="{{ route('reports.items', ['dari' => today()->format('Y-m-d'), 'sampai' => today()->format('Y-m-d')]) }}" class="text-sm font-semibold text-brand-700 hover:underline">Lihat semua</a>
                        @endif
                    </div>
                    @if($top->isEmpty())
                        <p class="text-sm text-stone-500">Belum ada penjualan hari ini.</p>
                    @else
                        <ol class="space-y-3" role="list">
                            @foreach($top as $n => $i)
                                <li class="flex items-center gap-3">
                                    <span class="h-7 w-7 shrink-0 rounded-full grid place-items-center text-xs font-extrabold {{ $n === 0 ? 'bg-brand-700 text-white' : 'bg-brand-50 text-brand-800' }}">{{ $n + 1 }}</span>
                                    <span class="flex-1 truncate text-sm">{{ $i->name }}</span>
                                    <span class="text-sm font-bold tabular-nums">{{ $qty($i->qty) }}<span class="font-normal text-stone-500"> terjual</span></span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </section>
            </div>
        </div>
    @else
        {{-- Staff without reports: big buttons for what they do here. --}}
        @php
            $actions = array_filter([
                $user->can('pos.sell') ? ['Kasir', 'Mulai jualan', 'pos.show', 'shopping-cart', 'bg-brand-700 text-white'] : null,
                $user->can('shift.manage') ? ['Shift', 'Buka atau tutup shift', 'shift.show', 'clock', 'bg-white text-stone-900'] : null,
                $user->can('kitchen.view') && \App\Support\Plan::has('kitchen') ? ['Layar Dapur', 'Pesanan yang harus dibuat', 'kitchen.show', 'fire', 'bg-white text-stone-900'] : null,
                $user->can('stock.count') && \App\Support\Plan::has('stock_ops') ? ['Hitung stok', 'Hitung barang di tempat', 'counts.create', 'clipboard-document-check', 'bg-white text-stone-900'] : null,
                $user->can('purchases.manage') && \App\Support\Plan::has('purchases') ? ['Pembelian', 'Catat belanja bahan', 'purchases.create', 'shopping-bag', 'bg-white text-stone-900'] : null,
                ['Panduan', 'Cara memakai sistem', 'help', 'book-open', 'bg-white text-stone-900'],
            ]);
        @endphp
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 max-w-4xl">
            @foreach($actions as [$label, $hint, $route, $actionIcon, $look])
                <a href="{{ route($route) }}" class="group flex items-center gap-4 rounded-3xl shadow-card p-5 {{ $look }} hover:shadow-lg transition-shadow focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="h-12 w-12 shrink-0 rounded-2xl grid place-items-center {{ str_contains($look, 'bg-brand') ? 'bg-white/15' : 'bg-brand-50 text-brand-700' }}" aria-hidden="true">
                        <x-dynamic-component :component="'heroicon-o-' . $actionIcon" class="h-6 w-6" />
                    </span>
                    <span><span class="block font-bold text-lg">{{ $label }}</span><span class="block text-sm opacity-75">{{ $hint }}</span></span>
                </a>
            @endforeach
        </div>
    @endisset
</x-app-layout>
