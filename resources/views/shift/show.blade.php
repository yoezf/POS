<x-app-layout title="Shift kasir">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); @endphp
    <div class="grid gap-6 max-w-3xl">
        @if($shift)
            <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4" aria-labelledby="now">
                <div class="flex flex-wrap justify-between gap-2">
                    <h2 id="now" class="font-semibold">Shift sekarang · {{ $outlet->name }}</h2>
                    <span class="text-sm text-stone-600">Dibuka {{ $shift->opened_at->format('d/m H:i') }}</span>
                </div>
                <dl class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-sm">
                    <div class="bg-stone-50 rounded-lg p-3"><dt class="text-stone-600">Transaksi</dt><dd class="text-lg font-semibold">{{ $summary['sales'] }}</dd></div>
                    <div class="bg-stone-50 rounded-lg p-3"><dt class="text-stone-600">Penjualan</dt><dd class="text-lg font-semibold">{{ $rp($summary['total']) }}</dd></div>
                    <div class="bg-stone-50 rounded-lg p-3"><dt class="text-stone-600">Modal awal</dt><dd class="text-lg font-semibold">{{ $rp($shift->opening_cash) }}</dd></div>
                    <div class="bg-stone-50 rounded-lg p-3"><dt class="text-stone-600">Dibatalkan</dt><dd class="text-lg font-semibold">{{ $summary['voids'] }}</dd></div>
                </dl>
                @if($summary['drawer_expenses'] > 0)
                    <p class="text-sm bg-kunyit-50 text-kunyit-900 rounded-lg px-3 py-2">Pengeluaran dari laci {{ $rp($summary['drawer_expenses']) }} sudah dikurangkan dari uang tunai yang seharusnya ada.</p>
                @endif
                <div>
                    <p class="text-sm font-medium mb-1">Per cara bayar</p>
                    <ul class="text-sm divide-y divide-stone-100 border border-stone-100 rounded-lg">
                        @forelse($summary['by_method'] as $method => $amount)
                            <li class="flex justify-between px-3 py-2"><span>{{ $methods[$method] ?? $method }}</span><span class="tabular-nums">{{ $rp($amount) }}</span></li>
                        @empty
                            <li class="px-3 py-2 text-stone-500">Belum ada penjualan.</li>
                        @endforelse
                    </ul>
                </div>
                <form method="POST" action="{{ route('shift.close', $shift) }}" class="border-t border-stone-100 pt-4 space-y-3">
                    @csrf
                    <h3 class="font-semibold">Tutup shift</h3>
                    <p class="text-sm text-stone-600">Hitung semua uang tunai di laci, lalu tulis jumlahnya. Sistem menampilkan selisihnya setelah disimpan.</p>
                    <div class="flex flex-wrap items-end gap-3">
                        <div>
                            <x-input-label for="counted_cash" value="Uang tunai yang dihitung (Rp) *" />
                            <x-text-input id="counted_cash" name="counted_cash" type="number" min="0" step="any" inputmode="numeric" class="mt-1 block w-48" required autocomplete="off" />
                        </div>
                        <div class="flex-1 min-w-48">
                            <x-input-label for="note" value="Catatan (opsional)" />
                            <x-text-input id="note" name="note" class="mt-1 block w-full" maxlength="255" />
                        </div>
                        <x-primary-button onclick="return confirm('Tutup shift sekarang?')">Tutup shift</x-primary-button>
                    </div>
                </form>
            </section>
        @else
            <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5">
                <p>Tidak ada shift terbuka di {{ $outlet->name }}. Shift dibuka dari layar kasir.</p>
                @can('pos.sell')<a href="{{ route('pos.show', ['outlet' => $outlet->id]) }}" class="inline-block mt-3 text-brand-700 font-semibold hover:underline">Buka kasir</a>@endcan
            </section>
        @endif

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto" aria-labelledby="hist">
            <h2 id="hist" class="font-semibold px-4 pt-4">Riwayat shift</h2>
            <table class="w-full text-sm mt-2">
                <thead class="bg-stone-50 text-left text-stone-600">
                    <tr><th class="px-4 py-3">Ditutup</th><th class="px-4 py-3">Kasir</th><th class="px-4 py-3">Outlet</th><th class="px-4 py-3 text-right">Seharusnya</th><th class="px-4 py-3 text-right">Dihitung</th><th class="px-4 py-3 text-right">Selisih</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($history as $h)
                        @php $d = $h->difference(); @endphp
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $h->closed_at->format('d/m H:i') }}</td>
                            <td class="px-4 py-3">{{ $h->user->name }}</td>
                            <td class="px-4 py-3 text-stone-600">{{ $h->outlet->name }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $rp($h->expected_cash) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $rp($h->counted_cash) }}</td>
                            <td @class(['px-4 py-3 text-right tabular-nums font-semibold', 'text-red-700' => $d < 0, 'text-emerald-700' => $d > 0])>{{ $d == 0 ? 'Pas' : ($d > 0 ? '+' : '-') . $rp(abs($d)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">Belum ada shift yang ditutup.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
</x-app-layout>
