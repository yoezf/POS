<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#266550">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ $business['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-canvas lg:bg-mint text-stone-900">
@php
    $groups = [
        // heading => [tone, [[label, route, active pattern, permission, Heroicon (outline), package feature?]]]
        '' => ['brand', [
            ['Dasbor', 'dashboard', 'dashboard', null, 'squares-2x2'],
        ]],
        'Penjualan' => ['brand', [
            ['Kasir', 'pos.show', 'pos.*', 'pos.sell', 'shopping-cart'],
            ['Penjualan', 'sales.index', 'sales.*', 'sales.view', 'receipt-percent'],
            ['Layar Dapur', 'kitchen.show', 'kitchen.*', 'kitchen.view', 'fire', 'kitchen'],
            ['Shift', 'shift.show', 'shift.*', 'shift.manage', 'clock'],
            ['Promo & voucher', 'promos.index', 'promos.*', 'promos.manage', 'ticket', 'promos'],
        ]],
        'Laporan' => ['telang', [
            ['Laporan penjualan', 'reports.sales', 'reports.sales', 'reports.sales', 'chart-bar'],
            ['Menu terlaris', 'reports.items', 'reports.items', 'reports.sales', 'trophy', 'reports'],
            ['Laba rugi', 'reports.profit', 'reports.profit', 'reports.finance', 'banknotes', 'reports'],
            ['Tanya AI', 'ai.index', 'ai.*', 'ai.ask', 'chat-bubble-left-ellipsis', 'ai'],
            ['Pengeluaran', 'expenses.index', 'expenses.*', 'expenses.manage', 'receipt-refund', 'expenses'],
            ['Ringkasan harian', 'insights.summary', 'insights.summary', 'reports.sales', 'chat-bubble-left-right', 'alerts'],
            ['Pengawasan kasir', 'insights.cashiers', 'insights.cashiers', 'reports.finance', 'eye', 'alerts'],
        ]],
        'Produk & stok' => ['pandan', [
            ['Produk', 'products.index', 'products.*', 'products.manage', 'cube'],
            ['Kategori', 'categories.index', 'categories.*', 'products.manage', 'tag'],
            ['Satuan', 'units.index', 'units.*', 'products.manage', 'scale'],
            ['Stok', 'stock.index', 'stock.*', 'stock.view', 'archive-box'],
            ['Pembelian', 'purchases.index', 'purchases.*', 'purchases.manage', 'shopping-bag', 'purchases'],
            ['Supplier', 'suppliers.index', 'suppliers.*', 'purchases.manage', 'truck', 'purchases'],
            ['Daftar belanja', 'insights.shopping', 'insights.shopping', 'purchases.manage', 'clipboard-document-list', 'purchases'],
            ['Transfer', 'transfers.index', 'transfers.*', 'stock.transfer', 'arrows-right-left', 'transfer'],
            ['Hitung stok', 'counts.index', 'counts.*', 'stock.count', 'clipboard-document-check', 'stock_ops'],
            ['Barang keluar', 'wastes.index', 'wastes.*', 'stock.count', 'trash', 'stock_ops'],
        ]],
        'Pengaturan' => ['kunyit', [
            ['Outlet', 'outlets.index', 'outlets.*', 'outlets.manage', 'building-storefront'],
            ['Pengguna', 'users.index', 'users.*', 'users.manage', 'users'],
            ['Peran & izin', 'roles.index', 'roles.*', 'roles.manage', 'shield-check', 'roles'],
            ['Pengaturan usaha', 'settings.edit', 'settings.*', 'settings.manage', 'cog-6-tooth'],
            ['Paket & lisensi', 'plan.show', 'plan.*', 'settings.manage', 'sparkles'],
            ['Cadangan data', 'backups.index', 'backups.*', 'settings.manage', 'circle-stack'],
            ['Tes perangkat', 'device.test', 'device.*', null, 'printer'],
            ['Panduan', 'help', 'help', null, 'book-open'],
        ]],
    ];
    // Full class names so Tailwind keeps them. The colour is only the dot beside a group's name and the page icon.
    $tones = [
        'brand' => ['dot' => 'bg-brand-200', 'page' => 'bg-brand-100 text-brand-700'],
        'telang' => ['dot' => 'bg-telang-300', 'page' => 'bg-telang-100 text-telang-700'],
        'pandan' => ['dot' => 'bg-pandan-300', 'page' => 'bg-pandan-100 text-pandan-700'],
        'kunyit' => ['dot' => 'bg-kunyit-300', 'page' => 'bg-kunyit-100 text-kunyit-700'],
    ];
    $pageIcon = $icon ?? null;
    $pageTone = 'brand';
    foreach ($groups as [$tone, $entries]) {
        foreach ($entries as $m) {
            if (request()->routeIs($m[2])) {
                [$pageIcon, $pageTone] = [$icon ?? $m[4], $tone];
            }
        }
    }
    $user = auth()->user();
    $initials = collect(explode(' ', trim($user->name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    $planLabel = config('pos.plans.' . \App\Support\Plan::status()['plan'] . '.label');
@endphp
<div x-data="{ open: false }" x-effect="document.body.classList.toggle('overflow-hidden', open)" @keydown.escape.window="open = false" class="min-h-screen lg:h-screen lg:p-4">
  {{-- On large screens the app is a floating frame with its own scrolling; on phones and tablets it fills the page. --}}
  <div class="min-h-screen md:flex bg-canvas relative lg:min-h-0 lg:h-full lg:rounded-[28px] lg:overflow-hidden lg:shadow-frame">
    {{-- Sidebar: drawer on phones, a column on wider screens --}}
    <aside id="menu-utama" :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 pt-[env(safe-area-inset-top)] w-72 max-w-[85vw] bg-brand-700 text-white/85 flex flex-col transform transition-transform duration-200 ease-out motion-reduce:transition-none
                  md:sticky md:top-0 md:h-screen md:w-64 md:max-w-none md:translate-x-0 md:shrink-0 lg:static lg:h-auto"
           :aria-hidden="(!open && window.innerWidth < 768).toString()">
        <div class="h-20 shrink-0 flex items-center gap-3 px-5">
            @if($business['logo'])
                <img src="{{ \App\Support\Tenancy::mediaUrl($business['logo']) }}" alt="" class="h-10 w-10 rounded-xl object-cover">
            @else
                <span class="h-10 w-10 rounded-xl bg-white text-brand-700 grid place-items-center font-extrabold text-lg" aria-hidden="true">{{ mb_substr($business['name'], 0, 1) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="font-bold text-white truncate leading-tight">{{ $business['name'] }}</p>
                <p class="text-xs text-white/70">Paket {{ $planLabel }}</p>
            </div>
            <button type="button" @click="open = false" class="md:hidden p-2 -mr-2 rounded-lg text-white/80 hover:bg-white/10 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white" aria-label="Tutup menu">
                <x-heroicon-o-x-mark class="h-6 w-6" aria-hidden="true" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto overscroll-contain px-3 pb-4 space-y-5 sidebar-scroll" aria-label="Menu utama">
            @foreach($groups as $heading => [$tone, $entries])
                @php $visible = array_filter($entries, fn ($m) => !$m[3] || $user->can($m[3])); $t = $tones[$tone]; @endphp
                @if($visible)
                    <div class="space-y-0.5">
                        @if($heading)
                            <p class="px-3 pb-1.5 pt-1 flex items-center gap-2 text-xs font-semibold text-white/70"><span class="h-1.5 w-1.5 rounded-full {{ $t['dot'] }}" aria-hidden="true"></span>{{ $heading }}</p>
                        @endif
                        @foreach($visible as $entry)
                            @php
                                [$label, $route, $pattern, $permission, $menuIcon] = $entry;
                                $locked = isset($entry[5]) && !\App\Support\Plan::has($entry[5]);
                                $active = request()->routeIs($pattern);
                            @endphp
                            <a href="{{ $locked ? route('plan.show', ['fitur' => $entry[5]]) : route($route) }}"
                               @class(['group flex items-center gap-3 rounded-xl px-3 py-2 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white',
                                       'bg-white/15 text-white font-bold' => $active,
                                       'hover:bg-white/10 hover:text-white' => !$active,
                                       'text-white/55' => $locked && !$active])
                               @if($active) aria-current="page" @endif>
                                <x-dynamic-component :component="'heroicon-o-' . $menuIcon" class="h-5 w-5 shrink-0" aria-hidden="true" />
                                <span class="flex-1 truncate">{{ $label }}</span>
                                @if($active)<span class="h-2 w-2 rounded-full bg-white" aria-hidden="true"></span>@endif
                                @if($locked)<x-heroicon-s-lock-closed class="h-3.5 w-3.5" aria-hidden="true" /><span class="sr-only">(paket {{ config('pos.plans.' . \App\Support\Plan::requiredFor($entry[5]) . '.label') }})</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="shrink-0 p-4 pt-2">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-full bg-white py-2.5 text-sm font-bold text-brand-800 hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-brand-700">
                    <x-heroicon-o-arrow-left-start-on-rectangle class="h-5 w-5" aria-hidden="true" />Keluar</button>
            </form>
        </div>
    </aside>
    <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-30 bg-kecap-950/50 md:hidden" aria-hidden="true"></div>

    <div class="flex-1 min-w-0 lg:flex lg:flex-col lg:min-h-0">
        <header class="sticky top-0 z-20 h-[calc(4rem+env(safe-area-inset-top))] pt-[env(safe-area-inset-top)] lg:h-[calc(5rem+env(safe-area-inset-top))] shrink-0 bg-canvas/90 backdrop-blur flex items-center gap-3 px-4 sm:px-6">
            <button type="button" @click="open = true" class="md:hidden p-2 -ml-2 rounded-xl text-stone-700 hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                    aria-label="Buka menu" aria-controls="menu-utama" :aria-expanded="open.toString()">
                <x-heroicon-o-bars-3 class="h-6 w-6" aria-hidden="true" />
            </button>
            <div class="flex items-center gap-3 min-w-0">
                @if($pageIcon)
                    <span class="hidden sm:grid h-10 w-10 shrink-0 rounded-2xl place-items-center {{ $tones[$pageTone]['page'] }}" aria-hidden="true">
                        <x-dynamic-component :component="'heroicon-o-' . $pageIcon" class="h-5 w-5" />
                    </span>
                @endif
                <h1 class="font-extrabold text-lg lg:text-xl tracking-tight truncate">{{ $title ?? '' }}</h1>
            </div>
            @if(auth()->user()->can('products.manage') && !request()->routeIs('products.*'))
                <form method="GET" action="{{ route('products.index') }}" role="search" class="hidden md:block flex-1 max-w-sm ml-4">
                    <label for="cari-produk" class="sr-only">Cari produk</label>
                    <div class="relative">
                        <x-heroicon-o-magnifying-glass class="h-5 w-5 text-stone-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true" />
                        <input id="cari-produk" name="q" type="search" placeholder="Cari produk..." autocomplete="off"
                               class="w-full rounded-full border-0 bg-white pl-11 pr-4 py-2.5 text-sm shadow-card placeholder:text-stone-400 focus:ring-2 focus:ring-brand-500">
                    </div>
                </form>
            @endif
            <div class="ml-auto flex items-center gap-2 sm:gap-3">
                <span class="hidden xl:inline text-sm text-stone-500">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                @can('pos.sell')
                    @unless(request()->routeIs('pos.*'))
                        <a href="{{ route('pos.show') }}" class="inline-flex items-center gap-2 rounded-full bg-brand-700 px-4 py-2.5 text-sm font-bold text-white shadow-card hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            <x-heroicon-o-shopping-cart class="h-5 w-5" aria-hidden="true" /><span class="hidden sm:inline">Buka kasir</span><span class="sr-only sm:hidden">Buka kasir</span></a>
                    @endunless
                @endcan
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-full bg-white pl-1 pr-1 sm:pr-3 py-1 shadow-card hover:bg-brand-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500">
                    <span class="h-9 w-9 rounded-full bg-brand-700 text-white grid place-items-center text-sm font-bold" aria-hidden="true">{{ $initials }}</span>
                    <span class="hidden sm:block leading-tight text-left"><span class="block text-sm font-semibold">{{ strtok($user->name, ' ') }}</span><span class="block text-xs text-stone-500">{{ $user->getRoleNames()->first() }}</span></span>
                    <span class="sr-only sm:hidden">Profil {{ $user->name }}</span>
                </a>
            </div>
        </header>

        <main class="relative p-4 pt-2 sm:p-6 sm:pt-2 lg:flex-1 lg:min-h-0 lg:overflow-y-auto">
            <div class="max-w-7xl">
            @can('settings.manage')
                @php
                    $ps = \App\Support\Plan::status();
                    $daysLeft = $ps['until'] ? (int) ceil(now()->diffInDays($ps['until'], false)) : null;
                    $notice = match (true) {
                        (bool) $ps['error'] => 'Kode lisensi tidak diterima: ' . $ps['error'],
                        $ps['grace'] => "Lisensi paket {$planLabel} berakhir {$ps['until']->format('d/m/Y')}. Perpanjang sebelum " . $ps['until']->copy()->addDays((int) config('pos.grace_days'))->format('d/m/Y') . ', setelah itu turun ke paket Gratis.',
                        $ps['expired'] => ($ps['source'] === 'license' ? 'Lisensi' : 'Masa coba') . ' sudah berakhir. Sekarang memakai paket Gratis: kasir tetap jalan, fitur paket atas terkunci.',
                        $ps['source'] === 'trial' && $daysLeft !== null && $daysLeft <= 5 => "Masa coba paket Pro tinggal {$daysLeft} hari.",
                        default => null,
                    };
                @endphp
                @if($notice && !request()->routeIs('plan.*'))
                    <div class="mb-4 rounded-2xl bg-kunyit-50 border border-kunyit-200 text-kunyit-900 px-4 py-3 text-sm flex flex-wrap items-center justify-between gap-2" role="status">
                        <span class="flex items-center gap-2"><x-heroicon-o-sparkles class="h-5 w-5 shrink-0 text-kunyit-600" aria-hidden="true" />{{ $notice }}</span>
                        <a href="{{ route('plan.show') }}" class="font-semibold underline">Paket & lisensi</a>
                    </div>
                @endif
            @endcan
            @if(session('ok'))
                <div class="mb-4 rounded-2xl bg-pandan-50 border border-pandan-200 text-pandan-900 px-4 py-3 text-sm flex gap-2" role="status"><x-heroicon-o-check-circle class="h-5 w-5 shrink-0 text-pandan-600" aria-hidden="true" /><span>{{ session('ok') }}</span></div>
            @endif
            @if(session('warn'))
                <div class="mb-4 rounded-2xl bg-kunyit-50 border border-kunyit-300 text-kunyit-900 px-4 py-3 text-sm flex gap-2" role="status"><x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0 text-kunyit-600" aria-hidden="true" /><span>{{ session('warn') }}</span></div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-2xl bg-cabai-50 border border-cabai-200 text-cabai-900 px-4 py-3 text-sm flex gap-2" role="alert"><x-heroicon-o-x-circle class="h-5 w-5 shrink-0 text-cabai-600" aria-hidden="true" /><span>{{ $errors->first() }}</span></div>
            @endif
            {{ $slot }}
            </div>
        </main>
    </div>
  </div>
</div>
</body>
</html>
