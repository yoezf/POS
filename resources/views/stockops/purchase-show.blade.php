<x-app-layout :title="'Pembelian ' . $purchase->number">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ','); @endphp
    <div class="grid gap-6 max-w-3xl">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <div class="flex flex-wrap justify-between gap-2 text-sm text-stone-600">
                <span>{{ $purchase->outlet->name }} · {{ $purchase->purchased_on->format('d/m/Y') }} · {{ $purchase->supplier->name ?? 'Tanpa supplier' }} · dicatat {{ $purchase->user->name }}</span>
                <span @class(['font-semibold', 'text-red-700' => $purchase->status === 'void', 'text-emerald-700' => $purchase->status === 'posted'])>{{ $purchase->status === 'void' ? 'Dibatalkan' : 'Masuk stok' }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-stone-600"><tr><th class="py-2">Barang</th><th class="py-2 text-right">Jumlah</th><th class="py-2 text-right">Harga</th><th class="py-2 text-right">Total</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($purchase->items as $i)
                            <tr>
                                <td class="py-2">{{ $i->product->name }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $q($i->qty) }} {{ $i->unit->name }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $rp($i->price) }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $rp($i->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="3" class="py-2 text-right">Total</th><th class="py-2 text-right tabular-nums">{{ $rp($purchase->total) }}</th></tr></tfoot>
                </table>
            </div>
            @if($purchase->note)<p class="text-sm text-stone-600">Catatan: {{ $purchase->note }}</p>@endif
            @if($purchase->status === 'void')<p class="text-sm bg-red-50 text-red-900 rounded-lg px-3 py-2">Dibatalkan {{ $purchase->voided_at->format('d/m H:i') }}: {{ $purchase->void_reason }}</p>@endif
        </section>
        @if($purchase->status === 'posted')
            <form method="POST" action="{{ route('purchases.void', $purchase) }}" class="bg-white border border-red-200 rounded-xl p-5 space-y-3">
                @csrf
                <h2 class="font-semibold text-red-800">Batalkan pembelian</h2>
                <p class="text-sm text-stone-600">Stok yang masuk dari pembelian ini dikurangi lagi.</p>
                <div>
                    <x-input-label for="reason" value="Alasan *" />
                    <x-text-input id="reason" name="reason" class="mt-1 block w-full" required maxlength="255" placeholder="mis. salah input jumlah" />
                </div>
                <x-danger-button onclick="return confirm('Batalkan pembelian ini?')"><x-heroicon-o-x-circle class="h-4 w-4" aria-hidden="true" /><span class="ms-2">Batalkan pembelian</span></x-danger-button>
            </form>
        @endif
    </div>
</x-app-layout>
