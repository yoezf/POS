<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#241815">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ $business['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-canvas text-stone-900">
@php
    // Each group has a colour (tailwind.config.js); it always sits beside the group's name and icons.
    $groups = [
        // heading => [tone, [[label, route, active pattern, permission, Heroicon (outline), package feature?]]]
        '' => ['brand', [
            ['Dasbor', 'dashboard', 'dashboard', null, 'home'],
        ]],
        'Penjualan' => ['brand', [
            ['Kasir', 'pos.show', 'pos.*', 'pos.sell', 'shopping-cart'],
            ['Penjualan', 'sales.index', 'sales.*', 'sales.view', 'receipt-percent'],
            ['Layar Dapur', 'kitchen.show', 'kitchen.*', 'kitchen.view', 'fire', 'kitchen'],
            ['Shift', 'shift.show', 'shift.*', 'shift.manage', 'clock'],
        ]],
        'Laporan' => ['telang', [
            ['Laporan penjualan', 'reports.sales', 'reports.sales', 'reports.sales', 'chart-bar'],
            ['Menu terlaris', 'reports.items', 'reports.items', 'reports.sales', 'trophy', 'reports'],
            ['Laba rugi', 'reports.profit', 'reports.profit', 'reports.finance', 'banknotes', 'reports'],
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
    // Full class names here so Tailwind keeps them.
    $tones = [
        'brand' => ['dot' => 'bg-brand-400', 'chip' => 'bg-brand-500/25 text-brand-200', 'on' => 'bg-brand-500 text-white', 'page' => 'bg-brand-100 text-brand-700', 'bar' => 'bg-brand-400'],
        'telang' => ['dot' => 'bg-telang-400', 'chip' => 'bg-telang-500/25 text-telang-200', 'on' => 'bg-telang-500 text-white', 'page' => 'bg-telang-100 text-telang-700', 'bar' => 'bg-telang-400'],
        'pandan' => ['dot' => 'bg-pandan-400', 'chip' => 'bg-pandan-500/25 text-pandan-200', 'on' => 'bg-pandan-500 text-white', 'page' => 'bg-pandan-100 text-pandan-700', 'bar' => 'bg-pandan-400'],
        'kunyit' => ['dot' => 'bg-kunyit-400', 'chip' => 'bg-kunyit-500/25 text-kunyit-200', 'on' => 'bg-kunyit-500 text-white', 'page' => 'bg-kunyit-100 text-kunyit-700', 'bar' => 'bg-kunyit-400'],
    ];
    // The page's own icon and colour: those of its menu entry, or an icon given by the page.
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
<div x-data="{ open: false }" x-effect="document.body.classList.toggle('overflow-hidden', open)" @keydown.escape.window="open = false" class="min-h-screen md:flex">
    {{-- Sidebar: fixed drawer on phones, a column on wider screens --}}
    <aside id="menu-utama" :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-72 max-w-[85vw] bg-kecap-900 text-kecap-200 flex flex-col transform transition-transform duration-200 ease-out motion-reduce:transition-none
                  md:sticky md:top-0 md:h-screen md:w-64 md:max-w-none md:translate-x-0 md:shrink-0"
           :aria-hidden="(!open && window.innerWidth < 768).toString()">
        <div class="h-16 shrink-0 flex items-center gap-3 px-4 border-b border-white/5">
            @if($business['logo'])
                <img src="{{ asset('storage/' . $business['logo']) }}" alt="" class="h-9 w-9 rounded-lg object-cover">
            @else
                <span class="h-9 w-9 rounded-lg bg-brand-600 text-white grid place-items-center font-bold" aria-hidden="true">{{ mb_substr($business['name'], 0, 1) }}</span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="font-semibold text-white truncate leading-tight">{{ $business['name'] }}</p>
                <p class="text-xs text-kecap-400">Paket {{ $planLabel }}</p>
            </div>
            <button type="button" @click="open = false" class="md:hidden p-2 -mr-1 rounded-lg text-kecap-300 hover:bg-white/5 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-kunyit-300" aria-label="Tutup menu">
                <x-heroicon-o-x-mark class="h-6 w-6" aria-hidden="true" />
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto overscroll-contain px-3 py-4 space-y-5 sidebar-scroll" aria-label="Menu utama">
            @foreach($groups as $heading => [$tone, $entries])
                @php $visible = array_filter($entries, fn ($m) => !$m[3] || $user->can($m[3])); $t = $tones[$tone]; @endphp
                @if($visible)
                    <div class="space-y-0.5">
                        @if($heading)
                            <p class="px-2 pb-1.5 flex items-center gap-2 text-xs font-semibold text-kecap-400"><span class="h-1.5 w-1.5 rounded-full {{ $t['dot'] }}" aria-hidden="true"></span>{{ $heading }}</p>
                        @endif
                        @foreach($visible as $entry)
                            @php
                                [$label, $route, $pattern, $permission, $menuIcon] = $entry;
                                $locked = isset($entry[5]) && !\App\Support\Plan::has($entry[5]);
                                $active = request()->routeIs($pattern);
                            @endphp
                            <a href="{{ $locked ? route('plan.show', ['fitur' => $entry[5]]) : route($route) }}"
                               @class(['group flex items-center gap-3 rounded-lg px-2 py-1.5 text-sm transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-kunyit-300',
                                       'bg-white/10 text-white font-semibold' => $active,
                                       'text-kecap-200 hover:bg-white/5 hover:text-white' => !$active && !$locked,
                                       'text-kecap-400 hover:bg-white/5' => !$active && $locked])
                               @if($active) aria-current="page" @endif>
                                <span @class(['h-7 w-7 shrink-0 rounded-md grid place-items-center', $t['on'] => $active, $t['chip'] => !$active, 'opacity-60' => $locked])>
                                    <x-dynamic-component :component="'heroicon-o-' . $menuIcon" class="h-4 w-4" aria-hidden="true" />
                                </span>
                                <span class="flex-1 truncate">{{ $label }}</span>
                                @if($locked)<x-heroicon-s-lock-closed class="h-3.5 w-3.5 text-kecap-400" aria-hidden="true" /><span class="sr-only">(paket {{ config('pos.plans.' . \App\Support\Plan::requiredFor($entry[5]) . '.label') }})</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>

        <div class="shrink-0 border-t border-white/5 p-3">
            <div class="flex items-center gap-3 px-2 py-2">
                <span class="h-9 w-9 shrink-0 rounded-full bg-kunyit-400 text-kecap-950 grid place-items-center text-sm font-bold" aria-hidden="true">{{ $initials }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-white truncate">{{ $user->name }}</p>
                    <p class="text-xs text-kecap-400 truncate">{{ $user->getRoleNames()->first() }}{{ $user->outlet ? ' · ' . $user->outlet->name : '' }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-1 mt-1">
                <a href="{{ route('profile.edit') }}" class="flex items-center justify-center gap-2 rounded-lg px-2 py-2 text-sm text-kecap-200 hover:bg-white/5 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-kunyit-300">
                    <x-heroicon-o-user-circle class="h-4 w-4" aria-hidden="true" />Profil</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-lg px-2 py-2 text-sm text-kecap-200 hover:bg-white/5 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-kunyit-300">
                        <x-heroicon-o-arrow-left-start-on-rectangle class="h-4 w-4" aria-hidden="true" />Keluar</button>
                </form>
            </div>
        </div>
    </aside>
    <div x-show="open" x-cloak x-transition.opacity @click="open = false" class="fixed inset-0 z-30 bg-kecap-950/50 md:hidden" aria-hidden="true"></div>

    <div class="flex-1 min-w-0">
        <header class="sticky top-0 z-20 h-16 bg-white/90 backdrop-blur border-b border-stone-200 flex items-center justify-between gap-3 px-4 sm:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="open = true" class="md:hidden p-2 -ml-2 rounded-lg text-stone-700 hover:bg-stone-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500"
                        aria-label="Buka menu" aria-controls="menu-utama" :aria-expanded="open.toString()">
                    <x-heroicon-o-bars-3 class="h-6 w-6" aria-hidden="true" />
                </button>
                @if($pageIcon)
                    <span class="h-9 w-9 shrink-0 rounded-lg grid place-items-center {{ $tones[$pageTone]['page'] }}" aria-hidden="true">
                        <x-dynamic-component :component="'heroicon-o-' . $pageIcon" class="h-5 w-5" />
                    </span>
                @endif
                <h1 class="font-bold text-lg tracking-tight truncate">{{ $title ?? '' }}</h1>
            </div>
            <div class="flex items-center gap-2">
                <span class="hidden lg:inline text-sm text-stone-500">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                @can('pos.sell')
                    @unless(request()->routeIs('pos.*'))
                        <a href="{{ route('pos.show') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-3 py-2 text-sm font-semibold text-white hover:bg-brand-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-500 focus-visible:ring-offset-2">
                            <x-heroicon-o-shopping-cart class="h-5 w-5" aria-hidden="true" /><span class="hidden sm:inline">Buka kasir</span><span class="sr-only sm:hidden">Buka kasir</span></a>
                    @endunless
                @endcan
            </div>
        </header>

        <main class="p-4 sm:p-6 max-w-6xl">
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
                    <div class="mb-4 rounded-xl bg-kunyit-50 border border-kunyit-200 text-kunyit-900 px-4 py-3 text-sm flex flex-wrap items-center justify-between gap-2" role="status">
                        <span class="flex items-center gap-2"><x-heroicon-o-sparkles class="h-5 w-5 shrink-0 text-kunyit-600" aria-hidden="true" />{{ $notice }}</span>
                        <a href="{{ route('plan.show') }}" class="font-semibold underline">Paket & lisensi</a>
                    </div>
                @endif
            @endcan
            @if(session('ok'))
                <div class="mb-4 rounded-xl bg-pandan-50 border border-pandan-200 text-pandan-900 px-4 py-3 text-sm flex gap-2" role="status"><x-heroicon-o-check-circle class="h-5 w-5 shrink-0 text-pandan-600" aria-hidden="true" /><span>{{ session('ok') }}</span></div>
            @endif
            @if(session('warn'))
                <div class="mb-4 rounded-xl bg-kunyit-50 border border-kunyit-300 text-kunyit-900 px-4 py-3 text-sm flex gap-2" role="status"><x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0 text-kunyit-600" aria-hidden="true" /><span>{{ session('warn') }}</span></div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-xl bg-brand-50 border border-brand-200 text-brand-900 px-4 py-3 text-sm flex gap-2" role="alert"><x-heroicon-o-x-circle class="h-5 w-5 shrink-0 text-brand-600" aria-hidden="true" /><span>{{ $errors->first() }}</span></div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
