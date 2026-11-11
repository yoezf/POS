<x-app-layout title="Hitung stok">
    @php $rp = fn ($v) => ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.'); @endphp
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        @include('stockops._outlet')
        <a href="{{ route('counts.create', ['outlet' => $outlet->id]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800"><x-heroicon-o-clipboard-document-check class="h-4 w-4" aria-hidden="true" />Mulai hitung</a>
    </div>
    <p class="text-sm text-stone-600 mb-3">Hitung buta: penghitung tidak melihat stok di sistem. Selisihnya baru terlihat setelah disimpan, lalu stok disamakan dengan hasil hitung.</p>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">Penghitung</th><th class="px-4 py-3 text-right">Barang</th><th class="px-4 py-3 text-right">Nilai selisih</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($counts as $c)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $c->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('counts.show', $c) }}" class="font-medium text-brand-700 hover:underline">{{ $c->number }}</a></td>
                        <td class="px-4 py-3">{{ $c->user->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $c->items_count }}</td>
                        <td @class(['px-4 py-3 text-right tabular-nums', 'text-red-700' => $c->value_difference < 0])>{{ $rp($c->value_difference) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">Belum pernah hitung stok di outlet ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
