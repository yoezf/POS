<x-app-layout :title="'Kartu stok: ' . $product->name">
    @php $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ','); @endphp
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <div>
            <p class="text-sm text-stone-600">{{ $outlet->name }} · satuan {{ $product->unit->name }}</p>
            <p class="text-2xl font-semibold tabular-nums">Stok sekarang: {{ $num($balance) }} {{ $product->unit->name }}</p>
        </div>
        <div class="flex items-end gap-3">
            @if($outlets->count() > 1)
                <form method="GET">
                    <label for="outlet" class="text-xs text-stone-600">Outlet</label>
                    <select id="outlet" name="outlet" onchange="this.form.submit()" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('stock.index', ['outlet' => $outlet->id]) }}" class="pb-2 text-sm text-brand-700 hover:underline">Kembali ke stok</a>
        </div>
    </div>

    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Jenis</th><th class="px-4 py-3 text-right">Masuk / keluar</th><th class="px-4 py-3 text-right">Saldo</th><th class="px-4 py-3">Referensi / catatan</th><th class="px-4 py-3">Oleh</th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($movements as $m)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap tabular-nums">{{ $m->created_at->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">{{ $m->typeLabel() }}</td>
                        <td @class(['px-4 py-3 text-right tabular-nums font-medium', 'text-emerald-700' => $m->qty > 0, 'text-red-700' => $m->qty < 0])>{{ $m->qty > 0 ? '+' : '' }}{{ $num($m->qty) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $num($m->balance) }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ collect([$m->reference, $m->note])->filter()->implode(' · ') ?: '-' }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $m->user->name ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-6 text-center text-stone-500">Belum ada pergerakan stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $movements->links() }}</div>
</x-app-layout>
