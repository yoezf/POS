<x-app-layout :title="'Penjualan ' . $sale->number">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); $q = fn ($v) => rtrim(rtrim(number_format((float) $v, 3, ',', '.'), '0'), ','); @endphp
    <div class="grid gap-6 max-w-2xl">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <div class="flex flex-wrap justify-between gap-2 text-sm text-stone-600">
                <span>{{ $sale->outlet->name }} · {{ $sale->paid_at->format('d/m/Y H:i') }} · {{ $sale->user->name }}</span>
                <span @class(['font-semibold', 'text-red-700' => $sale->status === 'void', 'text-emerald-700' => $sale->status === 'paid'])>{{ $sale->status === 'void' ? 'Dibatalkan' : ($sale->refund_of ? 'Retur' : 'Lunas') }}</span>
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
            @if($original)
                <p class="text-sm bg-kunyit-50 text-kunyit-900 rounded-lg px-3 py-2">Retur dari <a class="underline font-medium" href="{{ route('sales.show', $original) }}">{{ $original->number }}</a>. {{ $sale->note }}</p>
            @endif
            @foreach($refunds as $r)
                <p class="text-sm bg-kunyit-50 text-kunyit-900 rounded-lg px-3 py-2">Retur <a class="underline font-medium" href="{{ route('sales.show', $r) }}">{{ $r->number }}</a> · {{ $r->paid_at->format('d/m H:i') }} · {{ $rp(abs($r->total)) }} dikembalikan</p>
            @endforeach
            @if($sale->status === 'void')
                <p class="text-sm bg-red-50 text-red-900 rounded-lg px-3 py-2">Dibatalkan {{ $sale->voided_at->format('d/m H:i') }}: {{ $sale->void_reason }}</p>
            @endif
            <a href="{{ route('receipt.show', $sale) }}?print=1" target="_blank" rel="noopener" class="inline-flex items-center gap-2 text-brand-700 font-semibold hover:underline"><x-heroicon-o-printer class="h-4 w-4" aria-hidden="true" />Cetak ulang struk</a>
        </section>

        @if($sale->status === 'paid' && !$sale->refund_of && (auth()->user()->can('pos.void') || \App\Support\Plan::has('approvals')))
            @php
                $back = \App\Models\SaleItem::whereIn('sale_id', $refunds->pluck('id'))->whereNotNull('refund_item_id')->whereNull('parent_id')
                    ->selectRaw('refund_item_id, -SUM(qty) as q')->groupBy('refund_item_id')->pluck('q', 'refund_item_id');
                $canRefund = $sale->items->whereNull('parent_id')->filter(fn ($i) => $i->qty - ($back[$i->id] ?? 0) > 0.0005);
            @endphp
            @if($canRefund->isNotEmpty())
                <details class="bg-white border border-kunyit-200 rounded-xl p-5" @if($errors->hasAny(['items', 'method', 'reason'])) open @endif>
                    <summary class="font-semibold text-kunyit-900 cursor-pointer">Retur sebagian</summary>
                    <form method="POST" action="{{ route('sales.refund', $sale) }}" class="mt-3 space-y-3">
                        @csrf
                        <p class="text-sm text-stone-600">Isi jumlah yang dikembalikan pelanggan. Diskon, service, dan pajaknya ikut dikembalikan sebanding.</p>
                        <ul class="divide-y divide-stone-100 text-sm">
                            @foreach($canRefund as $i)
                                @php $max = $i->qty - ($back[$i->id] ?? 0); @endphp
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span>{{ $i->name }} <span class="text-stone-500">(bisa diretur {{ $q($max) }})</span></span>
                                    <input type="number" name="qty[{{ $i->id }}]" min="0" max="{{ $max }}" step="any" value="{{ old('qty.' . $i->id) }}" aria-label="Jumlah retur {{ $i->name }}" class="w-24 rounded-md border-stone-300 text-right focus:border-brand-500 focus:ring-brand-500">
                                </li>
                            @endforeach
                        </ul>
                        <x-input-error :messages="$errors->get('items')" />
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <x-input-label for="refund-reason" value="Alasan *" />
                                <x-text-input id="refund-reason" name="reason" class="mt-1 block w-full" required maxlength="200" :value="old('reason')" placeholder="mis. salah pesanan, makanan dingin" />
                                <x-input-error :messages="$errors->get('reason')" class="mt-1" />
                            </div>
                            <div>
                                <x-input-label for="refund-method" value="Dikembalikan lewat" />
                                <select id="refund-method" name="method" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                                    @foreach($sale->payments->pluck('method')->push('cash')->unique() as $m)
                                        <option value="{{ $m }}">{{ \App\Models\Setting::PAYMENT_METHODS[$m] ?? $m }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('method')" class="mt-1" />
                            </div>
                        </div>
                        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="restock" value="1" checked class="mt-0.5 rounded border-stone-300 text-brand-700 focus:ring-brand-600"> <span>Kembalikan bahannya ke stok <span class="text-stone-500">(hilangkan centang bila makanannya sudah terbuang)</span></span></label>
                        @cannot('pos.void')
                            <div>
                                <x-input-label for="refund-pin" value="PIN atasan *" />
                                <x-text-input id="refund-pin" name="pin" type="password" inputmode="numeric" autocomplete="off" class="mt-1 block w-40 tracking-widest" maxlength="6" required />
                                <x-input-error :messages="$errors->get('pin')" class="mt-1" />
                            </div>
                        @endcannot
                        <x-primary-button onclick="return confirm('Catat retur ini?')">Catat retur</x-primary-button>
                    </form>
                </details>
            @endif
        @endif

        @if($sale->status === 'paid' && !$sale->refund_of && $refunds->isEmpty())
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
