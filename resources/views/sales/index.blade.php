<x-app-layout title="Penjualan">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <form method="GET" class="flex flex-wrap items-end gap-2 mb-4">
        @if($outlets->count() > 1)
            <div>
                <label for="outlet" class="text-xs text-stone-600">Outlet</label>
                <select id="outlet" name="outlet" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
                </select>
            </div>
        @endif
        <div>
            <label for="tanggal" class="text-xs text-stone-600">Tanggal</label>
            <x-text-input id="tanggal" name="tanggal" type="date" class="mt-1 block" :value="$day->format('Y-m-d')" />
        </div>
        <x-secondary-button type="submit">Tampilkan</x-secondary-button>
    </form>

    @php $paid = $sales->where('status', 'paid'); @endphp
    <p class="text-sm text-stone-600 mb-3">{{ $paid->whereNull('refund_of')->count() }} transaksi lunas · {{ $rp($paid->sum('total')) }} · {{ $sales->where('status', 'void')->count() }} dibatalkan</p>

    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Jam</th><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">Kasir</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($sales as $s)
                    <tr @class(['text-stone-400' => $s->status === 'void'])>
                        <td class="px-4 py-3 tabular-nums">{{ $s->paid_at->format('H:i') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('sales.show', $s) }}" class="font-medium text-brand-700 hover:underline">{{ $s->number }}</a></td>
                        <td class="px-4 py-3">{{ $s->user->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $rp($s->total) }}</td>
                        <td class="px-4 py-3">{{ $s->status === 'void' ? 'Dibatalkan' : ($s->refund_of ? 'Retur' : 'Lunas') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">Belum ada penjualan di tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
