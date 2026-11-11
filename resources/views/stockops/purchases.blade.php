<x-app-layout title="Pembelian">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <div class="flex flex-wrap items-end gap-3">
            @include('stockops._outlet', ['keep' => ['bulan' => $month]])
            <form method="GET" class="flex items-end gap-2">
                <input type="hidden" name="outlet" value="{{ $outlet->id }}">
                <div>
                    <label for="bulan" class="text-xs text-stone-600">Bulan</label>
                    <x-text-input id="bulan" name="bulan" type="month" class="mt-1 block" :value="$month" onchange="this.form.submit()" />
                </div>
            </form>
        </div>
        <a href="{{ route('purchases.create', ['outlet' => $outlet->id]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Catat pembelian</a>
    </div>
    @php $posted = $purchases->where('status', 'posted'); @endphp
    <p class="text-sm text-stone-600 mb-3">{{ $posted->count() }} pembelian · {{ $rp($posted->sum('total')) }}</p>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">Supplier</th><th class="px-4 py-3">Dicatat oleh</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($purchases as $p)
                    <tr @class(['text-stone-400' => $p->status === 'void'])>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $p->purchased_on->format('d/m/Y') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('purchases.show', $p) }}" class="font-medium text-brand-700 hover:underline">{{ $p->number }}</a></td>
                        <td class="px-4 py-3">{{ $p->supplier->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $p->user->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $rp($p->total) }}</td>
                        <td class="px-4 py-3">{{ $p->status === 'void' ? 'Dibatalkan' : 'Masuk stok' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">Belum ada pembelian di bulan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
