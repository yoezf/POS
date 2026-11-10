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
    <header class="sticky top-0 z-10 h-14 bg-kecap-900 text-white flex items-center gap-3 px-4">
        <a href="{{ route('dashboard') }}" class="rounded-lg p-2 text-kecap-200 hover:bg-white/10 hover:text-white" aria-label="Kembali ke dasbor"><x-heroicon-o-arrow-left class="h-5 w-5" aria-hidden="true" /></a>
        <span class="h-8 w-8 rounded-lg bg-brand-600 grid place-items-center" aria-hidden="true"><x-heroicon-o-fire class="h-5 w-5" /></span>
        <h1 class="font-semibold text-lg">Layar Dapur</h1>
        @if($outlets->count() > 1)
            <form method="GET">
                <label for="outlet" class="sr-only">Outlet</label>
                <select id="outlet" name="outlet" onchange="this.form.submit()" class="text-sm rounded-md border-white/20 bg-kecap-800 text-white py-1">
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
                </select>
            </form>
        @else
            <span class="text-sm text-kecap-300">{{ $outlet->name }}</span>
        @endif
        <span class="ml-auto inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-sm font-semibold" role="status">
            <span class="h-2 w-2 rounded-full" :class="waiting.length ? 'bg-kunyit-400' : 'bg-pandan-400'" aria-hidden="true"></span><span x-text="waiting.length + ' pesanan menunggu'"></span></span>
        <button type="button" @click="sound = !sound; if (sound) beep()" class="rounded-lg p-2 text-kecap-200 hover:bg-white/10 hover:text-white" :aria-pressed="sound" :aria-label="sound ? 'Matikan bunyi' : 'Nyalakan bunyi'">
            <template x-if="sound"><x-heroicon-o-speaker-wave class="h-5 w-5" aria-hidden="true" /></template>
            <template x-if="!sound"><x-heroicon-o-speaker-x-mark class="h-5 w-5" aria-hidden="true" /></template>
        </button>
    </header>

    <p x-show="error" x-cloak class="bg-brand-50 text-brand-900 text-sm px-4 py-2" role="alert" x-text="error"></p>
    <p class="px-4 pt-3 text-xs text-stone-500 flex flex-wrap gap-x-4 gap-y-1" aria-label="Arti warna tiket">
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-pandan-500" aria-hidden="true"></span>di bawah 8 menit</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-kunyit-500" aria-hidden="true"></span>8–14 menit</span>
        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-brand-600" aria-hidden="true"></span>15 menit atau lebih</span>
    </p>

    <main class="p-4">
        <div class="grid gap-4 grid-cols-[repeat(auto-fill,minmax(260px,1fr))]">
            <template x-for="t in waiting" :key="t.id">
                <article class="bg-white rounded-2xl border border-stone-200 overflow-hidden flex flex-col shadow-sm">
                    <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-white"
                         :class="late(t) === 'late' ? 'bg-brand-600' : (late(t) === 'warn' ? 'bg-kunyit-500' : 'bg-pandan-600')">
                        <h2 class="text-lg font-bold truncate" x-text="t.label"></h2>
                        <span class="inline-flex items-center gap-1 font-bold tabular-nums whitespace-nowrap">
                            <x-heroicon-o-clock class="h-4 w-4" aria-hidden="true" /><span x-text="minutes(t) + ' mnt' + (late(t) === 'late' ? ' · lama' : '')"></span></span>
                    </div>
                    <div class="p-4 flex flex-col gap-3 flex-1">
                    <p x-show="t.void" class="text-sm font-bold text-brand-800 bg-brand-50 rounded px-2 py-1">DIBATALKAN, jangan dibuat</p>
                    <ul class="space-y-2">
                        <template x-for="(i, n) in t.items" :key="n">
                            <li class="text-lg leading-snug">
                                <b class="tabular-nums" x-text="i.qty + '×'"></b> <span x-text="i.name"></span>
                                <template x-for="tp in i.toppings" :key="tp"><span class="block text-base text-stone-600 pl-7" x-text="'+ ' + tp"></span></template>
                                <span x-show="i.note" class="block text-base font-semibold text-brand-700 pl-7" x-text="'✎ ' + i.note"></span>
                            </li>
                        </template>
                    </ul>
                    <div class="mt-auto flex gap-2">
                        <button type="button" @click="print(t)" class="rounded-lg border border-stone-300 px-3 hover:bg-stone-50" :aria-label="'Cetak tiket ' + t.label"><x-heroicon-o-printer class="h-5 w-5" aria-hidden="true" /></button>
                        <button type="button" @click="bluetooth(t)" class="rounded-lg border border-stone-300 px-3 hover:bg-stone-50" :aria-label="'Cetak Bluetooth ' + t.label"><x-heroicon-o-device-phone-mobile class="h-5 w-5" aria-hidden="true" /></button>
                        <button type="button" @click="mark(t, true)" class="flex-1 flex items-center justify-center gap-2 rounded-lg bg-pandan-600 text-white text-lg font-bold py-3 hover:bg-pandan-700">
                            <x-heroicon-o-check class="h-6 w-6" aria-hidden="true" />Siap
                        </button>
                    </div>
                    </div>
                </article>
            </template>
        </div>
        <p x-show="!waiting.length" class="text-center text-stone-500 text-lg py-16"><x-heroicon-o-fire class="h-12 w-12 mx-auto mb-3 text-stone-300" aria-hidden="true" />Belum ada pesanan. Pesanan dari kasir muncul di sini otomatis.</p>

        <section class="mt-8" aria-labelledby="ready-title">
            <h2 id="ready-title" class="text-sm font-semibold text-stone-600 mb-2">Sudah siap (30 menit terakhir)</h2>
            <div class="flex flex-wrap gap-2">
                <template x-for="t in ready" :key="t.id">
                    <span class="inline-flex items-center gap-2 bg-pandan-50 border border-pandan-200 text-pandan-900 rounded-full pl-2 pr-1 py-1 text-sm">
                        <x-heroicon-s-check-circle class="h-4 w-4 text-pandan-600" aria-hidden="true" />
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
