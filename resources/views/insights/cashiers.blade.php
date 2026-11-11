<x-app-layout title="Pengawasan kasir">
    @php $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.'); @endphp
    <form method="GET" class="flex flex-wrap items-end gap-3 mb-4">
        @if($outlets->count() > 1)
            <div>
                <label for="outlet" class="text-xs text-stone-600">Outlet</label>
                <select id="outlet" name="outlet" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="semua">Semua outlet</option>
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outlet === $o->id)>{{ $o->name }}</option>@endforeach
                </select>
            </div>
        @endif
        <div><label for="dari" class="text-xs text-stone-600">Dari</label><x-text-input id="dari" name="dari" type="date" class="mt-1 block" :value="$from->format('Y-m-d')" /></div>
        <div><label for="sampai" class="text-xs text-stone-600">Sampai</label><x-text-input id="sampai" name="sampai" type="date" class="mt-1 block" :value="$to->format('Y-m-d')" /></div>
        <x-secondary-button type="submit">Tampilkan</x-secondary-button>
    </form>
    <p class="text-sm text-stone-600 mb-3 max-w-3xl">Tanda muncul bila pembatalan di atas 3% transaksi, diskon di atas 10% transaksi, open bill dihapus setelah dikirim ke dapur, atau kas sering kurang. Tanda bukan bukti; periksa nota dan rekaman bila perlu.</p>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Kasir</th><th class="px-4 py-3 text-right">Transaksi</th><th class="px-4 py-3 text-right">Pembatalan</th><th class="px-4 py-3 text-right">Diskon</th><th class="px-4 py-3 text-right">Open bill dihapus</th><th class="px-4 py-3 text-right">Selisih kas</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($rows as $r)
                    <tr @class(['bg-amber-50/60' => $r->flags])>
                        <td class="px-4 py-3">
                            <span class="font-medium">{{ $r->name }}</span>
                            @foreach($r->flags as $f)<span class="block text-xs text-amber-900"><x-heroicon-s-exclamation-triangle class="inline h-3.5 w-3.5" aria-hidden="true" /> {{ $f }}</span>@endforeach
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->sales }}<span class="block text-xs text-stone-500">{{ $rp($r->net) }}</span></td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->voids }}@if($r->voids)<span class="block text-xs text-stone-500">{{ $rp($r->voidTotal) }}</span>@endif</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->discountCount }}@if($r->discountCount)<span class="block text-xs text-stone-500">{{ $rp($r->discount) }}</span>@endif</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->deleted }}@if($r->deletedKitchen)<span class="block text-xs text-red-700">{{ $r->deletedKitchen }} sudah di dapur</span>@endif</td>
                        <td @class(['px-4 py-3 text-right tabular-nums', 'text-red-700' => $r->cashDiff < 0])>{{ $rp($r->cashDiff) }}<span class="block text-xs text-stone-500">{{ $r->shortShifts }} dari {{ $r->shifts }} shift kurang</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">Belum ada aktivitas kasir di rentang ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($approvals->isNotEmpty())
        <h2 class="font-semibold mt-6 mb-2">Persetujuan atasan</h2>
        <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-600"><tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Aksi</th><th class="px-4 py-3">Diminta oleh</th><th class="px-4 py-3">Disetujui oleh</th><th class="px-4 py-3">Keterangan</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach($approvals as $a)
                        <tr>
                            <td class="px-4 py-2.5 whitespace-nowrap">{{ $a->created_at->format('d/m H:i') }}</td>
                            <td class="px-4 py-2.5">{{ ['void' => 'Batalkan penjualan', 'discount' => 'Diskon besar', 'refund' => 'Retur'][$a->action] ?? $a->action }}</td>
                            <td class="px-4 py-2.5">{{ $a->requester->name ?? '-' }}</td>
                            <td class="px-4 py-2.5">{{ $a->approver->name ?? '-' }}</td>
                            <td class="px-4 py-2.5 text-stone-600">{{ $a->reference }}@if($a->reason) · {{ $a->reason }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-app-layout>
