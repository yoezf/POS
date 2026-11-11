<x-app-layout title="Transfer stok">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <p class="text-sm text-stone-600">Kirim barang antar-outlet. Stok pengirim berkurang saat dikirim, stok penerima bertambah saat diterima.</p>
        <a href="{{ route('transfers.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Kirim barang</a>
    </div>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Nomor</th><th class="px-4 py-3">Dari</th><th class="px-4 py-3">Ke</th><th class="px-4 py-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($transfers as $t)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $t->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3"><a href="{{ route('transfers.show', $t) }}" class="font-medium text-brand-700 hover:underline">{{ $t->number }}</a></td>
                        <td class="px-4 py-3">{{ $t->from->name }}</td>
                        <td class="px-4 py-3">{{ $t->to->name }}</td>
                        <td class="px-4 py-3">
                            <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold',
                                'bg-amber-100 text-amber-900' => $t->status === 'sent',
                                'bg-emerald-100 text-emerald-900' => $t->status === 'received',
                                'bg-stone-100 text-stone-600' => $t->status === 'cancelled'])>{{ \App\Models\Transfer::STATUSES[$t->status] }}</span>
                            @if($t->status === 'sent' && in_array($t->to_outlet_id, $mine, true))<span class="ms-1 text-xs text-amber-800">perlu diterima</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">Belum ada transfer.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-app-layout>
