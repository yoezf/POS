<x-app-layout :title="'Transfer ' . $transfer->number">
    @php $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, ',', '.'), '0'), ','); @endphp
    <div class="grid gap-6 max-w-3xl">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <div class="flex flex-wrap justify-between gap-2 text-sm text-stone-600">
                <span><strong class="text-stone-900">{{ $transfer->from->name }}</strong> → <strong class="text-stone-900">{{ $transfer->to->name }}</strong> · dikirim {{ $transfer->user->name }}, {{ $transfer->created_at->format('d/m/Y H:i') }}</span>
                <span class="font-semibold">{{ \App\Models\Transfer::STATUSES[$transfer->status] }}</span>
            </div>
            @if($transfer->status === 'received')
                <p class="text-sm text-stone-600">Diterima {{ $transfer->receiver->name ?? '-' }}, {{ $transfer->received_at->format('d/m/Y H:i') }}</p>
            @endif
            @if($transfer->note)<p class="text-sm text-stone-600">Catatan: {{ $transfer->note }}</p>@endif

            @if($canReceive)
                <form method="POST" action="{{ route('transfers.receive', $transfer) }}" id="receive-form">@csrf</form>
            @endif
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="text-left text-stone-600"><tr><th class="py-2">Barang</th><th class="py-2 text-right">Dikirim</th><th class="py-2 text-right">{{ $canReceive ? 'Jumlah diterima' : 'Diterima' }}</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach($transfer->items as $i)
                            <tr>
                                <td class="py-2">{{ $i->product->name }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $q($i->qty) }} {{ $i->product->unit->name }}</td>
                                <td class="py-2 text-right tabular-nums">
                                    @if($canReceive)
                                        <label class="sr-only" for="r-{{ $i->id }}">Diterima {{ $i->product->name }}</label>
                                        <input id="r-{{ $i->id }}" form="receive-form" type="number" step="any" min="0" inputmode="decimal" name="received[{{ $i->id }}]" value="{{ (float) $i->qty }}" class="w-28 rounded-md border-stone-300 text-right focus:border-brand-500 focus:ring-brand-500">
                                    @elseif($i->qty_received !== null)
                                        <span @class(['text-red-700 font-semibold' => (float) $i->qty_received < (float) $i->qty])>{{ $q($i->qty_received) }} {{ $i->product->unit->name }}</span>
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        @if($canReceive)
            <div class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
                <p class="text-sm text-stone-600">Periksa barang yang datang. Kalau ada yang kurang atau rusak, ubah jumlahnya sebelum menerima.</p>
                <x-primary-button form="receive-form" class="gap-2"><x-heroicon-o-check-circle class="h-5 w-5" aria-hidden="true" />Terima barang</x-primary-button>
            </div>
        @endif
        @if($canCancel)
            <form method="POST" action="{{ route('transfers.cancel', $transfer) }}">
                @csrf
                <x-danger-button onclick="return confirm('Batalkan transfer ini? Stok kembali ke outlet pengirim.')"><x-heroicon-o-x-circle class="h-4 w-4" aria-hidden="true" /><span class="ms-2">Batalkan transfer</span></x-danger-button>
            </form>
        @endif
    </div>
</x-app-layout>
