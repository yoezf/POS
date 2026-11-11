<x-app-layout title="Daftar belanja">
    @php
        $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',') ?: '0';
        $business = \App\Models\Setting::get('business_name');
    @endphp
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        @include('stockops._outlet')
        <a href="{{ route('purchases.create', ['outlet' => $outlet->id]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"><x-heroicon-o-shopping-bag class="h-4 w-4" aria-hidden="true" />Catat pembelian</a>
    </div>
    <p class="text-sm text-stone-600 mb-4 max-w-3xl">Barang di bawah stok minimum atau diperkirakan habis dalam 3 hari. Jumlah beli = cukup untuk 7 hari dari pemakaian rata-rata 14 hari terakhir, dikurangi stok sekarang.</p>
    <div class="grid gap-4 max-w-3xl">
        @forelse($groups as $supplier => $items)
            @php
                $message = "Halo {$supplier}, pesanan untuk {$business} – {$outlet->name}:\n" . $items->map(fn ($i) => "- {$i->name} {$q($i->buy)} {$i->unit}")->implode("\n") . "\nTerima kasih.";
                $phone = $items->first()->phone ? \App\Support\WhatsApp::number($items->first()->phone) : null;
            @endphp
            <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3" aria-label="{{ $supplier }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-semibold">{{ $supplier }}</h2>
                    <a href="https://wa.me/{{ $phone }}?text={{ rawurlencode($message) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-sm font-semibold text-brand-700 hover:underline">
                        <x-heroicon-o-chat-bubble-left-right class="h-4 w-4" aria-hidden="true" />Kirim ke WhatsApp {{ $phone ? 'supplier' : '' }}</a>
                </div>
                <table class="w-full text-sm">
                    <thead class="text-left text-stone-600"><tr><th class="py-1">Barang</th><th class="py-1 text-right">Stok</th><th class="py-1 text-right">Habis dalam</th><th class="py-1 text-right">Beli</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($items as $i)
                            <tr>
                                <td class="py-2">{{ $i->name }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $q($i->stock) }} {{ $i->unit }}</td>
                                <td @class(['py-2 text-right tabular-nums', 'text-red-700 font-semibold' => $i->daysLeft !== null && $i->daysLeft < 1])>{{ $i->daysLeft === null ? '-' : ($i->daysLeft < 1 ? 'hari ini' : $q(floor($i->daysLeft)) . ' hari') }}</td>
                                <td class="py-2 text-right tabular-nums font-semibold">{{ $q($i->buy) }} {{ $i->unit }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @empty
            <p class="bg-white border border-stone-100 rounded-2xl shadow-card p-6 text-center text-stone-500">Stok aman. Belum ada yang perlu dibeli.</p>
        @endforelse
    </div>
</x-app-layout>
