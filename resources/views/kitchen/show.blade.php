<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layar Dapur · {{ $businessName }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-canvas text-stone-900 min-h-dvh">
<div x-data="kitchen(@js(['urls' => $urls]))">
    <header class="sticky top-0 z-10 h-14 bg-white border-b border-stone-200 flex items-center gap-3 px-4">
        <a href="{{ route('dashboard') }}" class="rounded-lg p-2 hover:bg-stone-100" aria-label="Kembali ke dasbor"><x-heroicon-o-arrow-left class="h-5 w-5" aria-hidden="true" /></a>
        <x-heroicon-o-fire class="h-6 w-6 text-brand-700" aria-hidden="true" />
        <h1 class="font-semibold text-lg">Layar Dapur</h1>
        @if($outlets->count() > 1)
            <form method="GET">
                <label for="outlet" class="sr-only">Outlet</label>
                <select id="outlet" name="outlet" onchange="this.form.submit()" class="text-sm rounded-md border-stone-300 py-1">
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
                </select>
            </form>
        @else
            <span class="text-sm text-stone-500">· {{ $outlet->name }}</span>
        @endif
        <span class="ml-auto text-sm font-medium" role="status" x-text="waiting.length + ' pesanan menunggu'"></span>
        <button type="button" @click="sound = !sound; if (sound) beep()" class="rounded-lg p-2 hover:bg-stone-100" :aria-pressed="sound" :aria-label="sound ? 'Matikan bunyi' : 'Nyalakan bunyi'">
            <template x-if="sound"><x-heroicon-o-speaker-wave class="h-5 w-5" aria-hidden="true" /></template>
            <template x-if="!sound"><x-heroicon-o-speaker-x-mark class="h-5 w-5" aria-hidden="true" /></template>
        </button>
    </header>

    <p x-show="error" x-cloak class="bg-red-50 text-red-900 text-sm px-4 py-2" role="alert" x-text="error"></p>

    <main class="p-4">
        <div class="grid gap-4 grid-cols-[repeat(auto-fill,minmax(260px,1fr))]">
            <template x-for="t in waiting" :key="t.id">
                <article class="bg-white rounded-xl border border-stone-200 border-t-[6px] p-4 flex flex-col gap-3"
                         :class="late(t) === 'late' ? 'border-t-red-600' : (late(t) === 'warn' ? 'border-t-amber-500' : 'border-t-emerald-600')">
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 class="text-lg font-bold" x-text="t.label"></h2>
                        <span class="font-bold tabular-nums" :class="late(t) === 'late' ? 'text-red-700' : (late(t) === 'warn' ? 'text-amber-700' : 'text-stone-600')" x-text="minutes(t) + ' mnt'"></span>
                    </div>
                    <p x-show="t.void" class="text-sm font-bold text-red-700 bg-red-50 rounded px-2 py-1">DIBATALKAN, jangan dibuat</p>
                    <ul class="space-y-2">
                        <template x-for="(i, n) in t.items" :key="n">
                            <li class="text-lg leading-snug">
                                <b class="tabular-nums" x-text="i.qty + '×'"></b> <span x-text="i.name"></span>
                                <template x-for="tp in i.toppings" :key="tp"><span class="block text-base text-stone-600 pl-7" x-text="'+ ' + tp"></span></template>
                                <span x-show="i.note" class="block text-base italic text-red-700 pl-7" x-text="i.note"></span>
                            </li>
                        </template>
                    </ul>
                    <div class="mt-auto flex gap-2">
                        <button type="button" @click="print(t)" class="rounded-lg border border-stone-300 px-3" :aria-label="'Cetak tiket ' + t.label"><x-heroicon-o-printer class="h-5 w-5" aria-hidden="true" /></button>
                        <button type="button" @click="bluetooth(t)" class="rounded-lg border border-stone-300 px-3" :aria-label="'Cetak Bluetooth ' + t.label"><x-heroicon-o-device-phone-mobile class="h-5 w-5" aria-hidden="true" /></button>
                        <button type="button" @click="mark(t, true)" class="flex-1 flex items-center justify-center gap-2 rounded-lg bg-brand-700 text-white text-lg font-bold py-3 hover:bg-brand-800">
                            <x-heroicon-o-check class="h-6 w-6" aria-hidden="true" />Siap
                        </button>
                    </div>
                </article>
            </template>
        </div>
        <p x-show="!waiting.length" class="text-center text-stone-500 text-lg py-16">Belum ada pesanan. Pesanan dari kasir muncul di sini otomatis.</p>

        <section class="mt-8" aria-labelledby="ready-title">
            <h2 id="ready-title" class="text-sm font-semibold text-stone-600 mb-2">Sudah siap (30 menit terakhir)</h2>
            <div class="flex flex-wrap gap-2">
                <template x-for="t in ready" :key="t.id">
                    <span class="inline-flex items-center gap-2 bg-white border border-stone-200 rounded-full pl-3 pr-1 py-1 text-sm">
                        <span x-text="t.label"></span>
                        <button type="button" @click="mark(t, false)" class="rounded-full border border-stone-300 px-2 py-0.5 text-xs font-medium hover:bg-stone-50">Kembalikan</button>
                    </span>
                </template>
                <span x-show="!ready.length" class="text-sm text-stone-400">-</span>
            </div>
        </section>
    </main>
</div>
</body>
</html>
