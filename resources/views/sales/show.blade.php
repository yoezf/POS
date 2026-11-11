<x-app-layout :title="'Penjualan ' . $sale->number">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ','); @endphp
    <div class="grid gap-6 max-w-2xl">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <div class="flex flex-wrap justify-between gap-2 text-sm text-stone-600">
                <span>{{ $sale->outlet->name }} · {{ $sale->paid_at->format('d/m/Y H:i') }} · {{ $sale->user->name }}</span>
                <span @class(['font-semibold', 'text-red-700' => $sale->status === 'void', 'text-emerald-700' => $sale->status === 'paid'])>{{ $sale->status === 'void' ? 'Dibatalkan' : 'Lunas' }}</span>
            </div>
            <ul class="divide-y divide-stone-100">
                @foreach($sale->items->whereNull('parent_id') as $item)
                    <li class="py-2">
                        <div class="flex justify-between gap-3"><span>{{ $q($item->qty) }}× {{ $item->name }}</span><span class="tabular-nums">{{ $rp($item->total) }}</span></div>
                        @foreach($item->toppings as $t)
                            <div class="flex justify-between gap-3 text-sm text-stone-600 pl-4"><span>{{ $t->name }} {{ $q($t->qty) }}×</span><span class="tabular-nums">{{ $rp($t->total) }}</span></div>
                        @endforeach
                        @if($item->note)<p class="text-sm italic text-brand-700 pl-4">✎ {{ $item->note }}</p>@endif
                    </li>
                @endforeach
            </ul>
            <dl class="border-t border-stone-100 pt-3 space-y-1 text-sm">
                @foreach(\App\Support\ReceiptText::totals($sale) as [$label, $amount])
                    <div @class(['flex justify-between', 'text-base font-bold' => $label === 'TOTAL', 'text-stone-600' => str_starts_with($label, 'Termasuk')])><dt>{{ $label === 'TOTAL' ? 'Total' : $label }}</dt><dd class="tabular-nums">Rp{{ $amount }}</dd></div>
                @endforeach
                @if($sale->takeaway)<div class="text-stone-600">Bungkus / takeaway</div>@endif
                @foreach($sale->payments as $p)
                    <div class="flex justify-between text-stone-600"><dt>{{ $p->label() }}</dt><dd class="tabular-nums">{{ $rp($p->amount) }}</dd></div>
                @endforeach
                @if($sale->change > 0)<div class="flex justify-between text-stone-600"><dt>Kembalian</dt><dd class="tabular-nums">{{ $rp($sale->change) }}</dd></div>@endif
            </dl>
            @if($sale->status === 'void')
                <p class="text-sm bg-red-50 text-red-900 rounded-lg px-3 py-2">Dibatalkan {{ $sale->voided_at->format('d/m H:i') }}: {{ $sale->void_reason }}</p>
            @endif
            <a href="{{ route('receipt.show', $sale) }}?print=1" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-brand-700 font-semibold hover:underline"><x-heroicon-o-printer class="h-4 w-4" aria-hidden="true" />Cetak ulang struk</a>
        </section>

        @if($sale->status === 'paid')
            @if(auth()->user()->can('pos.void') || \App\Support\Plan::has('approvals'))
                <form method="POST" action="{{ route('sales.void', $sale) }}" class="bg-white border border-red-200 rounded-xl p-5 space-y-3">
                    @csrf
                    <h2 class="font-semibold text-red-800">Batalkan penjualan</h2>
                    <p class="text-sm text-stone-600">Stok bahannya dikembalikan dan penjualan ini tidak dihitung lagi di shift dan laporan.</p>
                    <div>
                        <x-input-label for="reason" value="Alasan *" />
                        <x-text-input id="reason" name="reason" class="mt-1 block w-full" required maxlength="255" placeholder="mis. pelanggan batal, salah input" />
                    </div>
                    @cannot('pos.void')
                        <div>
                            <x-input-label for="pin" value="PIN atasan *" />
                            <x-text-input id="pin" name="pin" type="password" inputmode="numeric" autocomplete="off" class="mt-1 block w-40 tracking-widest" maxlength="6" required />
                            <x-input-error :messages="$errors->get('pin')" class="mt-1" />
                            <p class="text-xs text-stone-500 mt-1">Pembatalan harus disetujui atasan yang punya izin.</p>
                        </div>
                    @endcannot
                    <x-danger-button onclick="return confirm('Batalkan penjualan ini?')"><x-heroicon-o-x-circle class="h-4 w-4" aria-hidden="true" /><span class="ms-2">Batalkan penjualan</span></x-danger-button>
                </form>
            @endif
        @endif
    </div>
</x-app-layout>
