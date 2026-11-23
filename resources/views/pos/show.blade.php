<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#266550">
    <title>Kasir · {{ $boot['business']['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-canvas text-stone-900 h-dvh overflow-hidden">
<div x-data="pos(@js($boot))" class="h-full flex flex-col" @keydown.escape.window="draft = null; pay = null; bills = null">

    {{-- Top bar --}}
    <header class="h-[calc(3.5rem+env(safe-area-inset-top))] pt-[env(safe-area-inset-top)] shrink-0 bg-brand-700 text-white flex items-center gap-2 px-3">
        <a href="{{ route('dashboard') }}" class="rounded-lg p-2 text-white/80 hover:bg-white/10 hover:text-white" aria-label="Kembali ke dasbor"><x-heroicon-o-arrow-left class="h-5 w-5" aria-hidden="true" /></a>
        <span class="h-8 w-8 rounded-lg bg-white/15 grid place-items-center" aria-hidden="true"><x-heroicon-o-shopping-cart class="h-5 w-5" /></span>
        <span class="font-semibold truncate">{{ $boot['business']['name'] }}</span>
        @if(count($boot['outlets']) > 1)
            <form method="GET" class="ml-1">
                <label for="outlet" class="sr-only">Outlet</label>
                <select id="outlet" name="outlet" onchange="this.form.submit()" class="text-sm rounded-md border-white/20 bg-brand-800 text-white py-1">
                    @foreach($boot['outlets'] as $o)<option value="{{ $o->id }}" @selected($o->id === $boot['outlet']->id)>{{ $o->name }}</option>@endforeach
                </select>
            </form>
        @else
            <span class="text-sm text-white/70 truncate hidden sm:inline">{{ $boot['outlet']->name }}</span>
        @endif
        <div class="ml-auto flex items-center gap-2 text-sm">
            <span x-show="!online" x-cloak class="inline-flex items-center gap-1 rounded-full bg-kunyit-400 text-kecap-950 px-2 py-1 font-semibold" role="status"><x-heroicon-s-signal-slash class="h-4 w-4" aria-hidden="true" />Offline</span>
            <span x-show="queue.length" x-cloak class="rounded-full bg-kunyit-100 text-kunyit-900 px-2 py-1" role="status"
                  x-text="queue.length + ' transaksi menunggu dikirim'"></span>
            <button type="button" x-show="boot.features.openBill" @click="listBills()" class="flex items-center gap-2 rounded-lg px-3 py-2 font-medium text-white/80 hover:bg-white/10 hover:text-white"><x-heroicon-o-rectangle-stack class="h-5 w-5" aria-hidden="true" /><span class="hidden sm:inline">Open bill</span><span class="sr-only sm:hidden">Open bill</span></button>
            <a href="{{ route('shift.show', ['outlet' => $boot['outlet']->id]) }}" class="flex items-center gap-2 rounded-lg px-3 py-2 font-medium text-white/80 hover:bg-white/10 hover:text-white"><x-heroicon-o-clock class="h-5 w-5" aria-hidden="true" /><span x-text="shift ? 'Shift ' + shift.opened_at : 'Shift'"></span></a>
        </div>
    </header>

    <div x-show="error" x-cloak class="bg-cabai-50 border-b border-cabai-200 text-cabai-900 text-sm px-4 py-2 flex justify-between gap-3" role="alert">
        <span x-text="error"></span><button type="button" @click="error = ''" class="font-semibold">Tutup</button>
    </div>
    <div x-show="failed.length" x-cloak class="bg-cabai-50 border-b border-cabai-200 text-cabai-900 text-sm px-4 py-2 flex flex-wrap justify-between gap-3" role="alert">
        <span x-text="failed.length + ' penjualan offline ditolak server: ' + failed.map(f => f.failed).join('; ')"></span>
        <button type="button" @click="dropFailed()" class="font-semibold underline">Hapus dari perangkat</button>
    </div>

    <div class="flex-1 min-h-0 lg:grid lg:grid-cols-[1fr_400px]">
        {{-- Catalog --}}
        <section class="h-full min-h-0 flex flex-col" aria-label="Menu">
            <div class="p-3 space-y-2 shrink-0">
                <label for="search" class="sr-only">Cari menu</label>
                <div class="flex gap-2">
                    <div class="relative flex-1">
                        <x-heroicon-o-magnifying-glass class="h-5 w-5 text-stone-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                        <input id="search" type="search" x-model="search" placeholder="Cari menu atau kode..." autocomplete="off" @keydown.enter.prevent="searchEnter()"
                               class="w-full rounded-lg border-stone-300 pl-10 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <button type="button" @click="openScan()" title="Scan barcode dengan kamera" aria-label="Scan barcode"
                            class="shrink-0 grid h-[42px] w-[42px] place-items-center rounded-lg border border-brand-700 bg-brand-700 text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <x-heroicon-o-qr-code class="h-5 w-5" aria-hidden="true" /></button>
                    <button type="button" @click="showPhotos = !showPhotos" :aria-pressed="showPhotos" :title="showPhotos ? 'Sembunyikan foto menu' : 'Tampilkan foto menu'"
                            :class="showPhotos ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-stone-600 border-stone-300'"
                            class="shrink-0 grid h-[42px] w-[42px] place-items-center rounded-lg border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                        <x-heroicon-o-photo class="h-5 w-5" aria-hidden="true" /><span class="sr-only">Foto menu</span></button>
                </div>
                <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Kategori">
                    <button type="button" role="tab" :aria-selected="category === null" @click="category = null"
                            :class="category === null ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-stone-700 border-stone-300 hover:border-stone-400'"
                            class="shrink-0 rounded-full border px-4 py-2 text-sm font-semibold">Semua</button>
                    <template x-for="c in catalog.categories" :key="c.id">
                        <button type="button" role="tab" :aria-selected="category === c.id" @click="category = c.id"
                                :class="category === c.id ? 'bg-brand-700 text-white border-brand-700' : 'bg-white text-stone-700 border-stone-300 hover:border-stone-400'"
                                class="shrink-0 inline-flex items-center gap-2 rounded-full border px-4 py-2 text-sm font-semibold">
                            <span class="h-2.5 w-2.5 rounded-full" :class="catTone(c.id, 'dot')" aria-hidden="true"></span><span x-text="c.name"></span></button>
                    </template>
                </div>
            </div>
            <div class="flex-1 min-h-0 overflow-y-auto px-3 pb-24 lg:pb-3">
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-2">
                    <template x-for="p in products" :key="p.id">
                        <button type="button" @click="add(p)" :class="showPhotos ? 'overflow-hidden' : 'border-l-4 p-3 ' + catTone(p.category_id)"
                                class="relative text-left bg-white border border-stone-200 rounded-xl min-h-24 flex flex-col hover:shadow-md active:scale-[.98] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                            {{-- Photo, or an icon on the category colour when the menu has none (or the photo cannot load). --}}
                            <span x-show="showPhotos" class="relative aspect-[4/3] w-full grid place-items-center" :class="catTone(p.category_id, 'soft')" aria-hidden="true">
                                <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" /></svg>
                                <img x-show="p.image" :src="p.image" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover" x-on:error="p.image = null">
                            </span>
                            <span class="block font-semibold leading-snug" :class="showPhotos ? 'px-3 pt-2.5' : ''" x-text="p.name"></span>
                            <span class="mt-auto flex items-end justify-between gap-2" :class="showPhotos ? 'px-3 pb-3 pt-1.5' : 'pt-2'">
                                <span class="font-bold text-brand-700 tabular-nums" x-text="money(p.price)"></span>
                                <span x-show="p.toppings.length" class="text-[11px] font-semibold rounded-full bg-kunyit-100 text-kunyit-800 px-2 py-0.5">+ topping</span>
                            </span>
                            <span x-show="cart.some(l => l.product_id === p.id)" class="absolute top-2 right-2 min-w-6 h-6 px-1.5 rounded-full bg-brand-600 text-white text-xs font-bold grid place-items-center tabular-nums shadow"
                                  x-text="cart.filter(l => l.product_id === p.id).reduce((s, l) => s + l.qty, 0)" aria-hidden="true"></span>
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
                <h2 class="font-semibold flex items-center gap-2"><x-heroicon-o-receipt-percent class="h-5 w-5 text-brand-600" aria-hidden="true" /><span x-text="bill ? 'Open bill: ' + bill.label : 'Pesanan'"></span></h2>
                <div class="flex gap-1">
                    <button type="button" @click="clear()" x-show="cart.length" class="flex items-center gap-1 rounded-lg px-2 py-1 text-sm text-stone-600 hover:bg-stone-100"><x-heroicon-o-trash class="h-4 w-4" aria-hidden="true" />Kosongkan</button>
                    <button type="button" @click="cartOpen = false" class="lg:hidden rounded-lg px-2 py-1 text-sm hover:bg-stone-100">Tutup</button>
                </div>
            </div>
            <div x-show="split" x-cloak class="bg-kunyit-50 text-kunyit-900 text-sm px-4 py-2">Bagi tagihan: isi jumlah yang dibayar sekarang di tiap item.</div>
            <ul class="flex-1 min-h-0 overflow-y-auto divide-y divide-stone-100">
                <template x-for="l in cart" :key="l.key">
                    <li class="px-4 py-3">
                        <div class="flex justify-between gap-3">
                            <button type="button" @click="edit(l)" class="text-left flex-1 min-w-0">
                                <span class="font-medium block" x-text="l.name"></span>
                                <template x-for="t in l.toppings" :key="t.id"><span class="block text-xs text-stone-600" x-text="'+ ' + t.name.replace(/^\+\s*/, '') + (t.qty > 1 ? ' x' + t.qty : '')"></span></template>
                                <span x-show="l.note" class="block text-xs italic text-kunyit-700" x-text="'✎ ' + l.note"></span>
                            </button>
                            <span class="tabular-nums font-semibold" x-text="money(lineTotal(l))"></span>
                        </div>
                        <div class="mt-2 flex items-center gap-2" x-show="!split">
                            <button type="button" @click="step(l, -1)" class="h-9 w-9 rounded-full border border-stone-300 grid place-items-center hover:bg-stone-50" :aria-label="'Kurangi ' + l.name"><x-heroicon-o-minus class="h-4 w-4" aria-hidden="true" /></button>
                            <span class="w-8 text-center font-semibold tabular-nums" x-text="l.qty"></span>
                            <button type="button" @click="step(l, 1)" class="h-9 w-9 rounded-full bg-brand-600 text-white grid place-items-center hover:bg-brand-700" :aria-label="'Tambah ' + l.name"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" /></button>
                            <button type="button" @click="edit(l)" class="ml-auto inline-flex items-center gap-1 text-sm text-brand-700 font-medium"><x-heroicon-o-pencil-square class="h-4 w-4" aria-hidden="true" />Topping / catatan</button>
                        </div>
                        <template x-if="split">{{-- only while splitting: split is null otherwise --}}
                            <div class="mt-2 flex items-center gap-2 text-sm">
                                <label :for="'split-' + l.key">Bayar sekarang</label>
                                <input :id="'split-' + l.key" type="number" min="0" :max="l.qty" step="1" x-model.number="split[l.key]"
                                       class="w-20 rounded-md border-stone-300 py-1 focus:border-brand-500 focus:ring-brand-500">
                                <span class="text-stone-500" x-text="'dari ' + l.qty"></span>
                            </div>
                        </template>
                    </li>
                </template>
                <li x-show="!cart.length" class="px-4 py-12 text-center text-stone-500"><x-heroicon-o-shopping-cart class="h-10 w-10 mx-auto mb-2 text-stone-300" aria-hidden="true" />Ketuk menu untuk menambah pesanan.</li>
            </ul>
            <div class="border-t border-stone-200 bg-stone-50 p-4 space-y-3">
                <div class="flex items-center justify-between gap-2 text-sm" x-show="!split && cart.length && (boot.can.discount || boot.discount.approvals || boot.discount.promos.length)">
                    <span>Diskon <span x-show="disc && disc.kind === 'promo'" class="text-stone-500" x-text="disc && disc.promo ? '(' + disc.promo.name + ')' : ''"></span></span>
                    <span class="flex items-center gap-2">
                        <span x-show="disc" class="font-semibold tabular-nums text-cabai-700" x-text="'-' + money(discount)"></span>
                        <button type="button" @click="openDiscount()" class="rounded-lg border border-stone-300 bg-white px-3 py-1 font-medium hover:border-stone-400" x-text="disc ? 'Ubah' : 'Beri diskon'"></button>
                        <button type="button" x-show="disc" @click="clearDiscount()" class="rounded-lg p-1 text-stone-500 hover:bg-stone-200" aria-label="Hapus diskon"><x-heroicon-o-x-mark class="h-4 w-4" aria-hidden="true" /></button>
                    </span>
                </div>
                <div class="space-y-1.5 text-sm" x-show="Number(boot.charges.serviceRate) > 0 || Number(boot.charges.taxRate) > 0">
                    <label class="flex items-center gap-2" x-show="Number(boot.charges.serviceRate) > 0">
                        <input type="checkbox" x-model="useService" class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-600">
                        Kenakan service <span class="text-stone-500" x-text="pct(boot.charges.serviceRate)"></span>
                    </label>
                    <label class="flex items-center gap-2" x-show="Number(boot.charges.taxRate) > 0">
                        <input type="checkbox" x-model="useTax" class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-600">
                        Kenakan <span x-text="boot.charges.taxName || 'pajak'"></span> <span class="text-stone-500" x-text="pct(boot.charges.taxRate)"></span>
                    </label>
                    <label class="flex items-center gap-2">
                        <input type="checkbox" x-model="takeaway" @change="if (takeaway) useService = false" class="h-5 w-5 rounded border-stone-300 text-brand-700 focus:ring-brand-600">
                        Bungkus / takeaway <span class="text-stone-500">(label di dapur)</span>
                    </label>
                </div>
                <div class="space-y-1 text-sm text-stone-600" x-show="dueCharges.service || dueCharges.tax">
                    <div class="flex justify-between" x-show="dueCharges.service"><span x-text="'Service ' + pct(dueCharges.sr) + (boot.charges.included ? ' (termasuk)' : '')"></span><span class="tabular-nums" x-text="money(dueCharges.service)"></span></div>
                    <div class="flex justify-between" x-show="dueCharges.tax"><span x-text="boot.charges.taxName + ' ' + pct(dueCharges.tr) + (boot.charges.included ? ' (termasuk)' : '')"></span><span class="tabular-nums" x-text="money(dueCharges.tax)"></span></div>
                </div>
                <div class="flex justify-between text-lg font-bold">
                    <span x-text="split ? 'Dibayar sekarang' : 'Total'"></span><span class="tabular-nums" x-text="money(due)"></span>
                </div>
                <button type="button" @click="openPay()" :disabled="split ? !splitTotal : !cart.length"
                        class="w-full flex items-center justify-center gap-2 rounded-xl bg-brand-600 text-white font-bold py-4 text-lg shadow-sm disabled:opacity-40 hover:bg-brand-700"><x-heroicon-o-banknotes class="h-6 w-6" aria-hidden="true" />Bayar</button>
                <div class="grid grid-cols-2 gap-2 text-sm" x-show="boot.features.openBill">
                    <button type="button" @click="split ? split = null : startSplit()" :disabled="!cart.length"
                            class="flex items-center justify-center gap-2 rounded-lg border border-stone-300 bg-white py-2 font-medium disabled:opacity-40 hover:bg-stone-100"><x-heroicon-o-scissors class="h-4 w-4" aria-hidden="true" /><span x-text="split ? 'Batal bagi' : 'Bagi tagihan'"></span></button>
                    <button type="button" @click="saveBill()" :disabled="!cart.length || split"
                            class="flex items-center justify-center gap-2 rounded-lg border border-stone-300 bg-white py-2 font-medium disabled:opacity-40 hover:bg-stone-100"><x-heroicon-o-bookmark class="h-4 w-4" aria-hidden="true" />Simpan open bill</button>
                </div>
            </div>
        </aside>
    </div>

    {{-- Phone: cart button --}}
    <button type="button" @click="cartOpen = true" x-show="!cartOpen"
            class="lg:hidden fixed bottom-3 inset-x-3 z-20 rounded-xl bg-brand-600 text-white font-semibold py-4 px-5 flex items-center justify-between shadow-lg">
        <span class="flex items-center gap-2"><x-heroicon-o-shopping-cart class="h-5 w-5" aria-hidden="true" /><span x-text="'Pesanan (' + count + ')'"></span></span><span class="font-bold tabular-nums" x-text="money(total)"></span>
    </button>

    {{-- Open a shift first --}}
    <div x-show="!shift" x-cloak class="fixed inset-0 z-50 bg-black/40 grid place-items-center p-4" role="dialog" aria-modal="true" aria-labelledby="shift-title">
        <form @submit.prevent="openShift()" class="bg-white rounded-2xl p-6 w-full max-w-sm space-y-4">
            <span class="h-12 w-12 rounded-xl bg-kunyit-100 text-kunyit-700 grid place-items-center" aria-hidden="true"><x-heroicon-o-clock class="h-6 w-6" /></span>
            <h2 id="shift-title" class="text-lg font-semibold">Buka shift</h2>
            <p class="text-sm text-stone-600">Hitung uang di laci sebelum mulai berjualan.</p>
            <div>
                <label for="opening" class="text-sm font-medium">Modal awal di laci (Rp)</label>
                <input id="opening" type="number" min="0" step="any" inputmode="numeric" required x-model="shiftForm.cash"
                       class="mt-1 w-full rounded-lg border-stone-300 text-lg focus:border-brand-500 focus:ring-brand-500">
            </div>
            <p x-show="error" class="text-sm text-cabai-700" x-text="error"></p>
            <button type="submit" class="w-full rounded-xl bg-brand-600 text-white font-semibold py-3 hover:bg-brand-700">Buka shift</button>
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
                    <button type="button" @click="saveDraft()" class="flex-1 rounded-xl bg-brand-600 text-white py-3 font-semibold hover:bg-brand-700" x-text="draft.isNew ? 'Tambahkan' : 'Simpan'"></button>
                </div>
            </div>
        </div>
    </template>

    {{-- Barcode scanner: the camera fills the screen; every scan adds the menu to the cart and the camera stays open --}}
    <template x-if="scan">
        <div class="fixed inset-0 z-[60] flex flex-col bg-black text-white" role="dialog" aria-modal="true" aria-label="Scan barcode" @keydown.escape.window="closeScan()">
            <div class="flex items-center justify-between px-4 py-3">
                <h2 class="font-semibold">Scan barcode</h2>
                <button type="button" @click="closeScan()" class="rounded-full bg-white/15 p-2" aria-label="Tutup"><x-heroicon-o-x-mark class="h-5 w-5" aria-hidden="true" /></button>
            </div>
            <div class="relative min-h-0 flex-1 bg-stone-900">
                <video x-ref="scanVideo" playsinline muted autoplay class="h-full w-full object-cover" x-show="!scan.error"></video>
                <div class="pointer-events-none absolute inset-0 grid place-items-center" x-show="!scan.error">
                    <div class="h-40 w-72 max-w-[80%] rounded-2xl border-2 border-white/80 shadow-[0_0_0_999px_rgba(0,0,0,.35)]"></div>
                </div>
                <div class="absolute inset-0 grid place-items-center p-6 text-center" x-show="scan.error" x-cloak>
                    <p class="max-w-sm text-sm text-white/90" x-text="scan.error"></p>
                </div>
            </div>
            <div class="space-y-3 bg-stone-900 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] pt-3">
                <p class="rounded-xl px-4 py-2.5 text-center text-sm font-semibold" :class="scan.ok ? 'bg-pandan-700/30 text-pandan-100' : 'bg-cabai-700/40 text-cabai-100'" x-text="scan.msg" role="status"></p>
                <form @submit.prevent="scanManual()" class="flex gap-2">
                    <label for="scan-manual" class="sr-only">Ketik kode barcode</label>
                    <input id="scan-manual" x-model="scan.manual" inputmode="numeric" autocomplete="off" placeholder="Ketik kode jika kamera sulit membaca"
                           class="min-w-0 flex-1 rounded-xl border-0 bg-white/10 text-base text-white placeholder:text-white/50 focus:ring-2 focus:ring-white/60">
                    <button type="submit" class="rounded-xl bg-white/15 px-4 font-semibold">Tambah</button>
                </form>
                <button type="button" @click="closeScan()" class="w-full rounded-xl bg-brand-600 py-3 font-semibold hover:bg-brand-700">
                    Selesai <span class="font-normal text-white/80" x-text="count ? '(' + count + ' item, ' + money(total) + ')' : ''"></span>
                </button>
            </div>
        </div>
    </template>

    {{-- Discount: a promo the owner prepared, a voucher code, or a manual amount --}}
    <template x-if="discountSheet">
        <div class="fixed inset-0 z-50 bg-black/40 grid place-items-end sm:place-items-center p-0 sm:p-4" role="dialog" aria-modal="true" aria-labelledby="disc-title" @click.self="discountSheet = null" @keydown.escape.window="discountSheet = null">
            <div class="bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl p-5 space-y-4 max-h-[92dvh] overflow-y-auto">
                <div class="flex justify-between items-baseline">
                    <h2 id="disc-title" class="text-lg font-semibold">Diskon</h2>
                    <span class="text-sm text-stone-500">Belanja <span class="font-semibold tabular-nums" x-text="money(subtotal)"></span></span>
                </div>
                <div x-show="boot.discount.promos.length" class="space-y-2">
                    <p class="text-sm font-medium">Promo</p>
                    <template x-for="p in boot.discount.promos.filter(x => !x.code)" :key="p.id">
                        <button type="button" @click="applyPromo(p)" :disabled="!!promoProblem(p)"
                                class="w-full flex items-center justify-between gap-3 rounded-xl border border-stone-200 px-4 py-3 text-left enabled:hover:border-brand-500 enabled:hover:bg-brand-50 disabled:opacity-50">
                            <span><span class="block font-semibold" x-text="p.name"></span><span class="block text-xs text-stone-500" x-text="promoProblem(p) || (p.type === 'percent' ? p.value + '%' : money(p.value))"></span></span>
                            <span class="font-semibold tabular-nums text-cabai-700" x-show="!promoProblem(p)" x-text="'-' + money(promoAmount(p, subtotal))"></span>
                        </button>
                    </template>
                    <div class="flex gap-2">
                        <label for="disc-code" class="sr-only">Kode voucher</label>
                        <input id="disc-code" x-model="discountSheet.code" placeholder="Kode voucher" autocapitalize="none" autocomplete="off" @keydown.enter.prevent="applyCode()"
                               class="flex-1 rounded-lg border-stone-300 font-mono focus:border-brand-500 focus:ring-brand-500">
                        <button type="button" @click="applyCode()" class="rounded-lg border border-stone-300 px-4 font-medium">Pakai</button>
                    </div>
                </div>
                <div x-show="boot.can.discount || boot.discount.approvals" class="space-y-2 border-t border-stone-200 pt-4">
                    <p class="text-sm font-medium">Diskon manual</p>
                    <div class="flex gap-2">
                        <div class="inline-flex rounded-lg border border-stone-300 overflow-hidden" role="group" aria-label="Jenis diskon">
                            <button type="button" @click="discountSheet.kind = 'percent'" :class="discountSheet.kind === 'percent' ? 'bg-brand-700 text-white' : 'bg-white'" class="px-4 py-2 font-semibold">%</button>
                            <button type="button" @click="discountSheet.kind = 'amount'" :class="discountSheet.kind === 'amount' ? 'bg-brand-700 text-white' : 'bg-white'" class="px-4 py-2 font-semibold">Rp</button>
                        </div>
                        <label for="disc-value" class="sr-only">Besar diskon</label>
                        <input id="disc-value" type="number" min="0" step="any" inputmode="decimal" x-model="discountSheet.value" placeholder="0"
                               class="flex-1 rounded-lg border-stone-300 text-right text-lg focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <label for="disc-reason" class="sr-only">Alasan diskon</label>
                    <input id="disc-reason" x-model="discountSheet.reason" maxlength="120" :placeholder="boot.can.discount ? 'Alasan (opsional)' : 'Alasan diskon (wajib)'"
                           class="w-full rounded-lg border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <div x-show="discountNeedsPin" class="space-y-1">
                        <label for="disc-pin" class="text-sm font-medium">PIN atasan</label>
                        <input id="disc-pin" type="password" inputmode="numeric" autocomplete="off" maxlength="6" x-model="discountSheet.pin" class="w-40 rounded-lg border-stone-300 tracking-widest focus:border-brand-500 focus:ring-brand-500">
                        <p class="text-xs text-stone-500">Diskon di atas <span x-text="boot.discount.limit"></span>% perlu persetujuan atasan.</p>
                    </div>
                    <button type="button" @click="applyManual()" class="w-full rounded-xl bg-brand-600 text-white py-3 font-semibold hover:bg-brand-700">Terapkan diskon</button>
                </div>
                <p x-show="discountSheet.error" class="text-sm text-cabai-700" role="alert" x-text="discountSheet.error"></p>
                <button type="button" @click="discountSheet = null" class="w-full rounded-xl border border-stone-300 py-3 font-medium">Tutup</button>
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
                                :class="m.key in pay.amounts ? 'bg-brand-700 text-white border-brand-700' : 'bg-white border-stone-300 hover:border-stone-400'"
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
                {{-- Dynamic QRIS: code with the exact amount, then wait for the provider to report it paid --}}
                <template x-if="'qris_dinamis' in pay.amounts">
                    <div class="rounded-2xl border border-stone-200 bg-stone-50 p-4 text-center space-y-3">
                        <template x-if="!qris">
                            <button type="button" @click="qrisCreate()" :disabled="qrisBusy" class="w-full rounded-xl bg-brand-700 py-3 font-semibold text-white hover:bg-brand-800 disabled:opacity-60">
                                <span x-text="qrisBusy ? 'Membuat kode...' : 'Buat kode QR ' + money(pay.amounts.qris_dinamis || 0)"></span>
                            </button>
                        </template>
                        <template x-if="qris">
                            <div class="space-y-2">
                                <img :src="qris.img" alt="Kode QRIS" class="mx-auto h-56 w-56 rounded-xl bg-white p-2" x-show="qris.status === 'pending'">
                                <div x-show="qris.status === 'paid'" class="grid place-items-center py-6 text-pandan-700">
                                    <x-heroicon-o-check-circle class="h-16 w-16" aria-hidden="true" />
                                    <p class="mt-1 text-lg font-bold">Pembayaran diterima</p>
                                </div>
                                <p x-show="qris.status === 'expired'" class="py-4 font-semibold text-cabai-700">Kode kedaluwarsa. Buat kode baru.</p>
                                <p x-show="qris.status === 'pending'" class="text-sm">Pelanggan membayar <strong class="tabular-nums" x-text="money(qris.amount)"></strong>
                                    <span class="block text-xs text-stone-500" x-show="qris.unique_code" x-text="'(nota ' + money(qris.requested_amount) + ' + kode unik ' + qris.unique_code + ')'"></span></p>
                                <p x-show="qris.status === 'pending'" class="text-xs text-stone-500">Menunggu pembayaran... berlaku sekitar <span x-text="Math.max(1, Math.ceil(qris.seconds_left / 60))"></span> menit</p>
                                <div class="flex justify-center gap-2" x-show="qris.status !== 'paid'">
                                    <button type="button" @click="qrisStop()" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 text-sm">Ganti kode</button>
                                    <button type="button" x-show="qris.mode === 'sandbox' && qris.status === 'pending'" @click="qrisSimulate()" class="rounded-lg border border-kunyit-300 bg-kunyit-50 px-3 py-1.5 text-sm text-kunyit-900">Simulasikan bayar (sandbox)</button>
                                </div>
                                <p x-show="qris.mode === 'sandbox'" class="text-xs font-semibold text-kunyit-800">MODE SANDBOX: bukan uang sungguhan</p>
                            </div>
                        </template>
                    </div>
                </template>
                <div x-show="'cash' in pay.amounts" class="flex flex-wrap gap-2">
                    <template x-for="v in cashSuggestions()" :key="v">
                        <button type="button" @click="quickCash(v)" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium tabular-nums"
                                x-text="v === due ? 'Uang pas' : money(v)"></button>
                    </template>
                </div>
                <div class="flex justify-between text-lg">
                    <span>Kembalian</span><span class="font-bold tabular-nums" :class="change ? 'text-pandan-700' : ''" x-text="money(change)"></span>
                </div>
                <p x-show="paidSum < due" class="text-sm text-kunyit-800">Kurang <span x-text="money(due - paidSum)"></span>.</p>
                <p x-show="pay.error" class="text-sm text-cabai-700" role="alert" x-text="pay.error"></p>
                <div class="flex gap-2">
                    <button type="button" @click="pay = null" class="flex-1 rounded-xl border border-stone-300 py-3 font-medium">Batal</button>
                    <button type="button" @click="confirmPay()" :disabled="busy || paidSum < due" class="flex-1 rounded-xl bg-pandan-600 text-white py-3 font-bold disabled:opacity-40 hover:bg-pandan-700"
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
                    <span class="mx-auto mb-2 h-14 w-14 rounded-full grid place-items-center" :class="done.offline ? 'bg-kunyit-100 text-kunyit-700' : 'bg-pandan-100 text-pandan-700'" aria-hidden="true">
                        <template x-if="!done.offline"><x-heroicon-o-check-circle class="h-8 w-8" /></template>
                        <template x-if="done.offline"><x-heroicon-o-cloud-arrow-up class="h-8 w-8" /></template>
                    </span>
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
                        class="w-full rounded-xl bg-brand-600 text-white py-4 font-semibold hover:bg-brand-700" x-text="cart.length ? 'Lanjut ke sisa tagihan' : 'Transaksi baru'"></button>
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
                            <button type="button" @click="deleteBill(b)" class="text-sm text-cabai-700 font-medium" :aria-label="'Hapus ' + b.label">Hapus</button>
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
