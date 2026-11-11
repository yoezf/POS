{{-- Outlet + date range for the reports, with quick ranges and a CSV download of what is shown. --}}
@php
    $base = ['outlet' => $outlet];
    $t = today();
    $quick = [
        'Hari ini' => [$t, $t],
        'Kemarin' => [$t->copy()->subDay(), $t->copy()->subDay()],
        '7 hari' => [$t->copy()->subDays(6), $t],
        'Bulan ini' => [$t->copy()->startOfMonth(), $t],
        'Bulan lalu' => [$t->copy()->subMonthNoOverflow()->startOfMonth(), $t->copy()->subMonthNoOverflow()->endOfMonth()],
    ];
@endphp
<div class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 mb-4 space-y-3">
    <form method="GET" class="flex flex-wrap items-end gap-3">
        @if($outlets->count() > 1)
            <div>
                <label for="outlet" class="text-xs text-stone-600">Outlet</label>
                <select id="outlet" name="outlet" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="semua">Semua outlet</option>
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outlet === $o->id)>{{ $o->name }}</option>@endforeach
                </select>
            </div>
        @endif
        <div>
            <label for="dari" class="text-xs text-stone-600">Dari</label>
            <x-text-input id="dari" name="dari" type="date" class="mt-1 block" :value="$from->format('Y-m-d')" />
        </div>
        <div>
            <label for="sampai" class="text-xs text-stone-600">Sampai</label>
            <x-text-input id="sampai" name="sampai" type="date" class="mt-1 block" :value="$to->format('Y-m-d')" />
        </div>
        <x-secondary-button type="submit">Tampilkan</x-secondary-button>
        <a href="{{ request()->fullUrlWithQuery(['unduh' => 'csv']) }}" class="inline-flex items-center gap-1 px-3 py-2 text-sm font-semibold text-brand-700 hover:underline">
            <x-heroicon-o-arrow-down-tray class="h-4 w-4" aria-hidden="true" />Unduh Excel (CSV)
        </a>
    </form>
    @if($limited ?? false)
        <p class="text-sm rounded-lg bg-amber-50 text-amber-900 px-3 py-2">Paket Gratis menampilkan 30 hari terakhir. <a href="{{ route('plan.show', ['fitur' => 'reports']) }}" class="font-semibold underline">Laporan lengkap ada di paket Usaha</a></p>
    @endif
    <nav class="flex flex-wrap gap-2" aria-label="Rentang cepat">
        @foreach($quick as $label => [$a, $b])
            @php $on = $a->isSameDay($from) && $b->isSameDay($to); @endphp
            <a href="{{ request()->url() . '?' . http_build_query($base + ['dari' => $a->format('Y-m-d'), 'sampai' => $b->format('Y-m-d')]) }}"
               @class(['rounded-full px-3 py-1 text-xs font-semibold border', 'bg-brand-700 text-white border-brand-700' => $on, 'border-stone-300 text-stone-700 hover:bg-stone-100' => !$on])
               @if($on) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>
</div>
