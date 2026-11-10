<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#961d30">
    <title>Kasir · {{ $boot['business']['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-canvas text-stone-900 h-dvh overflow-hidden">
<div x-data="pos(@js($boot))" class="h-full flex flex-col" @keydown.escape.window="draft = null; pay = null; bills = null">

    {{-- Top bar --}}
    <header class="h-14 shrink-0 bg-white border-b border-stone-200 flex items-center gap-2 px-3">
        <a href="{{ route('dashboard') }}" class="rounded-lg px-2 py-2 text-sm text-stone-600 hover:bg-stone-100" aria-label="Kembali ke dasbor"><x-heroicon-o-arrow-left class="h-5 w-5" aria-hidden="true" /></a>
        <span class="font-semibold truncate">{{ $boot['business']['name'] }}</span>
        @if(count($boot['outlets']) > 1)
            <form method="GET" class="ml-1">
                <label for="outlet" class="sr-only">Outlet</label>
                <select id="outlet" name="outlet" onchange="this.form.submit()" class="text-sm rounded-md border-stone-300 py-1">
                    @foreach($boot['outlets'] as $o)<option value="{{ $o->id }}" @selected($o->id === $boot['outlet']->id)>{{ $o->name }}</option>@endforeach
                </select>
            </form>
        @else
            <span class="text-sm text-stone-500 truncate hidden sm:inline">· {{ $boot['outlet']->name }}</span>
        @endif
        <div class="ml-auto flex items-center gap-2 text-sm">
            <span x-show="!online" x-cloak class="rounded-full bg-amber-100 text-amber-900 px-2 py-1 font-semibold" role="status">Offline</span>
            <span x-show="queue.length" x-cloak class="rounded-full bg-amber-50 text-amber-900 px-2 py-1" role="status"
                  x-text="queue.length + ' transaksi menunggu dikirim'"></span>
            <button type="button" x-show="boot.features.openBill" @click="listBills()" class="flex items-center gap-2 rounded-lg px-3 py-2 font-medium hover:bg-stone-100"><x-heroicon-o-rectangle-stack class="h-5 w-5" aria-hidden="true" /><span class="hidden sm:inline">Open bill</span><span class="sr-only sm:hidden">Open bill</span></button>
            <a href="{{ route('shift.show', ['outlet' => $boot['outlet']->id]) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 font-medium hover:bg-stone-100"><x-heroicon-o-clock class="h-5 w-5" aria-hidden="true" /><span x-text="shift ? 'Shift ' + shift.opened_at : 'Shift'"></span></a>
        </div>
    </header>

    <div x-show="error" x-cloak class="bg-red-50 border-b border-red-200 text-red-900 text-sm px-4 py-2 flex justify-between gap-3" role="alert">
        <span x-text="error"></span><button type="button" @click="error = ''" class="font-semibold">Tutup</button>
    </div>
    <div x-show="failed.length" x-cloak class="bg-red-50 border-b border-red-200 text-red-900 text-sm px-4 py-2 flex flex-wrap justify-between gap-3" role="alert">
        <span x-text="failed.length + ' penjualan offline ditolak server: ' + failed.map(f => f.failed).join('; ')"></span>
        <button type="button" @click="dropFailed()" class="font-semibold underline">Hapus dari perangkat</button>
    </div>

    <div class="flex-1 min-h-0 lg:grid lg:grid-cols-[1fr_400px]">
        {{-- Catalog --}}
        <section class="h-full min-h-0 flex flex-col" aria-label="Menu">
            <div class="p-3 space-y-2 shrink-0">
                <label for="search" class="sr-only">Cari menu</label>
                <div class="relative">
                    <x-heroicon-o-magnifying-glass class="h-5 w-5 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                    <input id="search" type="search" x-model="search" placeholder="Cari menu atau kode..." autocomplete="off"
                           class="w-full rounded-lg border-stone-300 pl-10 focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Kategori">
                    <button type="button" role="tab" :aria-selected="category === null" @click="category = null"
                            :class="category === null ? 'bg-brand-700 text-white' : 'bg-white text-stone-700 border border-stone-300'"
                            class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold">Semua</button>
                    <template x-for="c in catalog.categories" :key="c.id">
                        <button type="button" role="tab" :aria-selected="category === c.id" @click="category = c.id" x-text="c.name"
                                :class="category === c.id ? 'bg-brand-700 text-white' : 'bg-white text-stone-700 border border-stone-300'"
                                class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold"></button>
                    </template>
                </div>
            </div>
            <div class="flex-1 min-h-0 overflow-y-auto px-3 pb-24 lg:pb-3">
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2">
                    <template x-for="p in products" :key="p.id">
                        <button type="button" @click="add(p)" class="text-left bg-white border border-stone-200 rounded-xl p-3 min-h-24 hover:border-brand-400 active:scale-[.98] transition">
                            <span class="block font-semibold leading-snug" x-text="p.name"></span>
                            <span class="block text-sm text-stone-600 mt-1" x-text="money(p.price)"></span>
                            <span x-show="p.toppings.length" class="mt-1 inline-block text-xs rounded bg-amber-50 text-amber-800 px-1.5 py-0.5">+ topping</span>
                        </button>
                    </template>
                </div>
                <p x-show="!products.length" class="text-center text-stone-500 py-10">Tidak ada menu. Tambahkan di menu Produk.</p>
            </div>
        </section>

        {{-- Cart --}}
        <aside :class="cartOpen ? 'translate-y-0' : 'translate-y-full lg:translate-y-0'"
               class="fixed inset-x-0 bottom-0 top-14 z-30 lg:static lg:z-auto bg-white border-l border-stone-200 flex flex-col transition-transform"
               aria-label="Keranjang">
            <div class="px-4 py-3 border-b border-stone-200 flex items-center justify-between gap-2">
                <h2 class="font-semibold" x-text="bill ? 'Open bill: ' + bill.label : 'Pesanan'"></h2>
                <div class="flex gap-1">
                    <button type="button" @click="clear()" x-show="cart.length" class="flex items-center gap-1 rounded-lg px-2 py-1 text-sm text-stone-600 hover:bg-stone-100"><x-heroicon-o-trash class="h-4 w-4" aria-hidden="true" />Kosongkan</button>
                    <button type="button" @click="cartOpen = false" class="lg:hidden rounded-lg px-2 py-1 text-sm hover:bg-stone-100">Tutup</button>
                </div>
            </div>
            <div x-show="split" x-cloak class="bg-amber-50 text-amber-900 text-sm px-4 py-2">Bagi tagihan: isi jumlah yang dibayar sekarang di tiap item.</div>
            <ul class="flex-1 min-h-0 overflow-y-auto divide-y divide-stone-100">
                <template x-for="l in cart" :key="l.key">
                    <li class="px-4 py-3">
                        <div class="flex justify-between gap-3">
                            <button type="button" @click="edit(l)" class="text-left flex-1 min-w-0">
                                <span class="font-medium block" x-text="l.name"></span>
                                <template x-for="t in l.toppings" :key="t.id"><span class="block text-xs text-stone-600" x-text="'+ ' + t.name.replace(/^\+\s*/, '') + (t.qty > 1 ? ' x' + t.qty : '')"></span></template>
                                <span x-show="l.note" class="block text-xs italic text-brand-700" x-text="'✎ ' + l.note"></span>
                            </button>
                            <span class="tabular-nums font-semibold" x-text="money(lineTotal(l))"></span>
                        </div>
                        <div class="mt-2 flex items-center gap-2" x-show="!split">
                            <button type="button" @click="step(l, -1)" class="h-9 w-9 rounded-lg border border-stone-300 text-lg" :aria-label="'Kurangi ' + l.name">−</button>
                            <span class="w-8 text-center tabular-nums" x-text="l.qty"></span>
                            <button type="button" @click="step(l, 1)" class="h-9 w-9 rounded-lg border border-stone-300 text-lg" :aria-label="'Tambah ' + l.name">+</button>
                            <button type="button" @click="edit(l)" class="ml-auto text-sm text-brand-700 font-medium">Topping / catatan</button>
                        </div>
                        <div class="mt-2 flex items-center gap-2 text-sm" x-show="split" x-cloak>
                            <label :for="'split-' + l.key">Bayar sekarang</label>
                            <input :id="'split-' + l.key" type="number" min="0" :max="l.qty" step="1" x-model.number="split[l.key]"
                                   class="w-20 rounded-md border-stone-300 py-1 focus:border-brand-500 focus:ring-brand-500">
                            <span class="text-stone-500" x-text="'dari ' + l.qty"></span>
                        </div>
                    </li>
                </template>
                <li x-show="!cart.length" class="px-4 py-10 text-center text-stone-500">Ketuk menu untuk menambah pesanan.</li>
            </ul>
            <div class="border-t border-stone-200 p-4 space-y-3">
                <div class="flex items-center justify-between text-sm" x-show="boot.can.discount && !split">
                    <label for="discount">Diskon (Rp)</label>
                    <input id="discount" type="number" min="0" step="any" x-model.number="discount" inputmode="numeric"
                           class="w-32 rounded-md border-stone-300 py-1 text-right focus:border-brand-500 focus:ring-brand-500">
                </div>
                <label class="flex items-center gap-2 text-sm" x-show="Number(boot.charges.serviceRate) > 0">
                    <input type="checkbox" x-model="takeaway" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600">
                    Bungkus / takeaway <span class="text-stone-500">(tanpa service)</span>
                </label>
                <div class="space-y-1 text-sm text-stone-600" x-show="dueCharges.service || dueCharges.tax">
                    <div class="flex justify-between" x-show="dueCharges.service"><span x-text="'Service ' + pct(dueCharges.sr) + (boot.charges.included ? ' (termasuk)' : '')"></span><span class="tabular-nums" x-text="money(dueCharges.service)"></span></div>
                    <div class="flex justify-between" x-show="dueCharges.tax"><span x-text="boot.charges.taxName + ' ' + pct(dueCharges.tr) + (boot.charges.included ? ' (termasuk)' : '')"></span><span class="tabular-nums" x-text="money(dueCharges.tax)"></span></div>
                </div>
                <div class="flex justify-between text-lg font-bold">
                    <span x-text="split ? 'Dibayar sekarang' : 'Total'"></span><span class="tabular-nums" x-text="money(due)"></span>
                </div>
                <button type="button" @click="openPay()" :disabled="split ? !splitTotal : !cart.length"
                        class="w-full flex items-center justify-center gap-2 rounded-xl bg-brand-700 text-white font-semibold py-4 text-lg disabled:opacity-40 hover:bg-brand-800"><x-heroicon-o-banknotes class="h-6 w-6" aria-hidden="true" />Bayar</button>
                <div class="grid grid-cols-2 gap-2 text-sm" x-show="boot.features.openBill">
                    <button type="button" @click="split ? split = null : startSplit()" :disabled="!cart.length"
                            class="flex items-center justify-center gap-2 rounded-lg border border-stone-300 py-2 font-medium disabled:opacity-40"><x-heroicon-o-scissors class="h-4 w-4" aria-hidden="true" /><span x-text="split ? 'Batal bagi' : 'Bagi tagihan'"></span></button>
                    <button type="button" @click="saveBill()" :disabled="!cart.length || split"
                            class="flex items-center justify-center gap-2 rounded-lg border border-stone-300 py-2 font-medium disabled:opacity-40"><x-heroicon-o-bookmark class="h-4 w-4" aria-hidden="true" />Simpan open bill</button>
                </div>
            </div>
        </aside>
    </div>

    {{-- Phone: cart button --}}
    <button type="button" @click="cartOpen = true" x-show="!cartOpen"
            class="lg:hidden fixed bottom-3 inset-x-3 z-20 rounded-xl bg-brand-700 text-white font-semibold py-4 px-5 flex justify-between shadow-lg">
        <span x-text="'Pesanan (' + count + ')'"></span><span x-text="money(total)"></span>
    </button>

    {{-- Open a shift first --}}
    <div x-show="!shift" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" role="dialog" aria-modal="true" aria-labelledby="shift-title">
        <form @submit.prevent="openShift()" class="bg-white rounded-2xl p-6 w-full max-w-sm space-y-4">
            <h2 id="shift-title" class="text-lg font-semibold">Buka shift</h2>
            <p class="text-sm text-stone-600">Hitung uang di laci sebelum mulai berjualan.</p>
            <div>
                <label for="opening" class="text-sm font-medium">Modal awal di laci (Rp)</label>
                <input id="opening" type="number" min="0" step="any" inputmode="numeric" required x-model="shiftForm.cash"
                       class="mt-1 w-full rounded-lg border-stone-300 text-lg focus:border-brand-500 focus:ring-brand-500">
            </div>
            <p x-show="error" class="text-sm text-red-700" x-text="error"></p>
            <button type="submit" class="w-full rounded-xl bg-brand-700 text-white font-semibold py-3">Buka shift</button>
        </form>
    </div>

    {{-- Toppings and note --}}
    <template x-if="draft">
        <div class="fixed inset-0 z-50 bg-black/40 grid place-items-end sm:place-items-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="draft-title" @click.self="draft = null">
            <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 space-y-4 max-h-[90dvh] overflow-y-auto">
                <h2 id="draft-title" class="text-lg font-semibold" x-text="draft.line.name"></h2>
                <div x-show="draft.product.toppings.length">
                    <p class="text-sm font-medium mb-2">Topping (per item)</p>
                    <ul class="space-y-2">
                        <template x-for="t in draft.product.toppings" :key="t.id">
                            <li class="flex items-center justify-between gap-3">
                                <span><span x-text="t.name"></span> <span class="text-sm text-stone-500" x-text="money(t.price)"></span></span>
                                <span class="flex items-center gap-2">
                                    <button type="button" @click="setTopping(t, -1)" class="h-9 w-9 rounded-lg border border-stone-300" :aria-label="'Kurangi ' + t.name">−</button>
                                    <span class="w-6 text-center tabular-nums" x-text="toppingQty(t)"></span>
                                    <button type="button" @click="setTopping(t, 1)" class="h-9 w-9 rounded-lg border border-stone-300" :aria-label="'Tambah ' + t.name">+</button>
                                </span>
                            </li>
                        </template>
                    </ul>
                </div>
                <div>
                    <label for="note" class="text-sm font-medium">Catatan</label>
                    <input id="note" type="text" maxlength="191" x-model="draft.line.note" placeholder="mis. tidak pedas, es sedikit"
                           class="mt-1 w-full rounded-lg border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                </div>
                <div class="flex items-center gap-3">
                    <label for="draft-qty" class="text-sm font-medium">Jumlah</label>
                    <input id="draft-qty" type="number" min="1" step="1" x-model.number="draft.line.qty" class="w-24 rounded-lg border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <span class="ml-auto font-semibold tabular-nums" x-text="money(lineTotal(draft.line))"></span>
                </div>
                <div class="flex gap-2">
                    <button type="button" @click="draft = null" class="flex-1 rounded-xl border border-stone-300 py-3 font-medium">Batal</button>
                    <button type="button" @click="saveDraft()" class="flex-1 rounded-xl bg-brand-700 text-white py-3 font-semibold" x-text="draft.isNew ? 'Tambahkan' : 'Simpan'"></button>
                </div>
            </div>
        </div>
    </template>

    {{-- Pay --}}
    <template x-if="pay">
        <div class="fixed inset-0 z-50 bg-black/40 grid place-items-end sm:place-items-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="pay-title" @click.self="pay = null">
            <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 space-y-4 max-h-[92dvh] overflow-y-auto">
                <div class="flex justify-between items-baseline">
                    <h2 id="pay-title" class="text-lg font-semibold">Bayar</h2>
                    <span class="text-2xl font-bold tabular-nums" x-text="money(due)"></span>
                </div>
                <div class="flex flex-wrap gap-2" aria-label="Cara bayar">
                    <template x-for="m in payMethods" :key="m.key">
                        <button type="button" @click="toggleMethod(m.key)" :aria-pressed="m.key in pay.amounts" x-text="m.label"
                                :class="m.key in pay.amounts ? 'bg-brand-700 text-white border-brand-700' : 'bg-white border-stone-300'"
                                class="rounded-full border px-4 py-2 text-sm font-semibold"></button>
                    </template>
                </div>
                <template x-for="(amount, method) in pay.amounts" :key="method">
                    <div class="flex items-center gap-3">
                        <label :for="'amt-' + method" class="w-28 text-sm font-medium" x-text="payMethods.find(m => m.key === method).label"></label>
                        <input :id="'amt-' + method" type="number" min="0" step="any" inputmode="numeric" x-model.number="pay.amounts[method]"
                               class="flex-1 rounded-lg border-stone-300 text-right text-lg focus:border-brand-500 focus:ring-brand-500">
                    </div>
                </template>
                <div x-show="'cash' in pay.amounts" class="flex flex-wrap gap-2">
                    <template x-for="v in cashSuggestions()" :key="v">
                        <button type="button" @click="quickCash(v)" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium tabular-nums"
                                x-text="v === due ? 'Uang pas' : money(v)"></button>
                    </template>
                </div>
                <div class="flex justify-between text-lg">
                    <span>Kembalian</span><span class="font-bold tabular-nums" :class="change ? 'text-emerald-700' : ''" x-text="money(change)"></span>
                </div>
                <p x-show="paidSum < due" class="text-sm text-amber-800">Kurang <span x-text="money(due - paidSum)"></span>.</p>
                <p x-show="pay.error" class="text-sm text-red-700" role="alert" x-text="pay.error"></p>
                <div class="flex gap-2">
                    <button type="button" @click="pay = null" class="flex-1 rounded-xl border border-stone-300 py-3 font-medium">Batal</button>
                    <button type="button" @click="confirmPay()" :disabled="busy || paidSum < due" class="flex-1 rounded-xl bg-brand-700 text-white py-3 font-semibold disabled:opacity-40"
                            x-text="busy ? 'Menyimpan...' : 'Selesai'"></button>
                </div>
            </div>
        </div>
    </template>

    {{-- Paid --}}
    <template x-if="done">
        <div class="fixed inset-0 z-50 bg-black/40 grid place-items-end sm:place-items-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="done-title">
            <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 space-y-4">
                <div class="text-center">
                    <h2 id="done-title" class="text-lg font-semibold" x-text="done.offline ? 'Tersimpan offline' : 'Lunas'"></h2>
                    <p class="text-sm text-stone-600" x-text="done.offline ? 'Akan dikirim otomatis saat internet kembali.' : done.number"></p>
                    <p class="text-3xl font-bold mt-2 tabular-nums" x-show="done.change > 0" x-text="'Kembalian ' + money(done.change)"></p>
                </div>
                <div x-show="!done.offline" class="grid grid-cols-2 gap-2">
                    <button type="button" @click="print()" class="flex items-center justify-center gap-2 rounded-xl border border-stone-300 py-3 font-medium"><x-heroicon-o-printer class="h-5 w-5" aria-hidden="true" />Cetak struk</button>
                    <button type="button" @click="bluetooth()" class="flex items-center justify-center gap-2 rounded-xl border border-stone-300 py-3 font-medium"><x-heroicon-o-device-phone-mobile class="h-5 w-5" aria-hidden="true" />Printer Bluetooth</button>
                </div>
                <div x-show="done.kitchen && boot.features.kitchen" class="grid grid-cols-2 gap-2">
                    <button type="button" @click="window.open(done.kitchen.print + '?print=1', '_blank', 'noopener')" class="flex items-center justify-center gap-2 rounded-xl border border-stone-300 py-3 font-medium">
                        <x-heroicon-o-fire class="h-5 w-5" aria-hidden="true" />Tiket dapur</button>
                    <button type="button" @click="kitchenBluetooth()" class="flex items-center justify-center gap-2 rounded-xl border border-stone-300 py-3 font-medium">
                        <x-heroicon-o-device-phone-mobile class="h-5 w-5" aria-hidden="true" />Tiket via Bluetooth</button>
                </div>
                <form x-show="!done.offline" @submit.prevent="whatsapp()" class="flex gap-2">
                    <label for="wa" class="sr-only">Nomor WhatsApp pelanggan</label>
                    <input id="wa" type="tel" inputmode="tel" x-model="done.phone" placeholder="Nomor WhatsApp pelanggan"
                           class="flex-1 rounded-lg border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <button type="submit" class="flex items-center gap-2 rounded-lg border border-stone-300 px-4 font-medium"><x-heroicon-o-chat-bubble-left-right class="h-5 w-5" aria-hidden="true" />Kirim</button>
                </form>
                <button type="button" @click="done = null; $nextTick(() => document.getElementById('search').focus())"
                        class="w-full rounded-xl bg-brand-700 text-white py-4 font-semibold" x-text="cart.length ? 'Lanjut ke sisa tagihan' : 'Transaksi baru'"></button>
            </div>
        </div>
    </template>

    {{-- Open bills --}}
    <template x-if="bills">
        <div class="fixed inset-0 z-50 bg-black/40 grid place-items-end sm:place-items-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="bills-title" @click.self="bills = null">
            <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 space-y-3 max-h-[85dvh] overflow-y-auto">
                <div class="flex justify-between items-center">
                    <h2 id="bills-title" class="text-lg font-semibold">Open bill</h2>
                    <button type="button" @click="bills = null" class="text-sm font-medium">Tutup</button>
                </div>
                <ul class="divide-y divide-stone-100">
                    <template x-for="b in bills" :key="b.id">
                        <li class="py-3 flex items-center gap-3">
                            <button type="button" @click="loadBill(b)" class="flex-1 text-left">
                                <span class="font-semibold block" x-text="b.label"></span>
                                <span class="text-sm text-stone-600" x-text="b.at + ' · ' + money(b.total)"></span>
                            </button>
                            <button type="button" @click="deleteBill(b)" class="text-sm text-red-700 font-medium" :aria-label="'Hapus ' + b.label">Hapus</button>
                        </li>
                    </template>
                    <li x-show="!bills.length" class="py-6 text-center text-stone-500">Belum ada open bill.</li>
                </ul>
            </div>
        </div>
    </template>
</div>
</body>
</html>
