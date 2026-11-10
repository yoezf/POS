<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title . ' · ' : '' }}{{ $business['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-stone-100 text-stone-900">
@php
    $groups = [
        // heading => [[label, route, active pattern, permission, Heroicon (outline)]]
        '' => [
            ['Dasbor', 'dashboard', 'dashboard', null, 'home'],
        ],
        'Penjualan' => [
            ['Kasir', 'pos.show', 'pos.*', 'pos.sell', 'shopping-cart'],
            ['Penjualan', 'sales.index', 'sales.*', 'sales.view', 'receipt-percent'],
            ['Layar Dapur', 'kitchen.show', 'kitchen.*', 'kitchen.view', 'fire', 'kitchen'],
            ['Shift', 'shift.show', 'shift.*', 'shift.manage', 'clock'],
        ],
        'Laporan' => [
            ['Laporan penjualan', 'reports.sales', 'reports.sales', 'reports.sales', 'chart-bar'],
            ['Menu terlaris', 'reports.items', 'reports.items', 'reports.sales', 'trophy', 'reports'],
            ['Laba rugi', 'reports.profit', 'reports.profit', 'reports.finance', 'banknotes', 'reports'],
            ['Ringkasan harian', 'insights.summary', 'insights.summary', 'reports.sales', 'chat-bubble-left-right', 'alerts'],
            ['Pengawasan kasir', 'insights.cashiers', 'insights.cashiers', 'reports.finance', 'eye', 'alerts'],
        ],
        'Produk & stok' => [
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
        ],
        'Pengaturan' => [
            ['Outlet', 'outlets.index', 'outlets.*', 'outlets.manage', 'building-storefront'],
            ['Pengguna', 'users.index', 'users.*', 'users.manage', 'users'],
            ['Peran & izin', 'roles.index', 'roles.*', 'roles.manage', 'shield-check', 'roles'],
            ['Pengaturan usaha', 'settings.edit', 'settings.*', 'settings.manage', 'cog-6-tooth'],
            ['Tes perangkat', 'device.test', 'device.*', null, 'printer'],
            ['Paket & lisensi', 'plan.show', 'plan.*', 'settings.manage', 'sparkles'],
            ['Cadangan data', 'backups.index', 'backups.*', 'settings.manage', 'circle-stack'],
            ['Panduan', 'help', 'help', null, 'book-open'],
        ],
    ];
    $menu = collect($groups)->flatten(1);
    // The page's own icon: the one of its menu entry, or one given by the page.
    $pageIcon = $icon ?? (collect($menu)->first(fn ($m) => request()->routeIs($m[2]))[4] ?? null);
@endphp
<div x-data="{ open: false }" class="min-h-screen md:flex">
    {{-- Sidebar --}}
    <aside :class="open ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-stone-200 transform transition-transform md:translate-x-0 md:static md:shrink-0">
        <div class="h-16 flex items-center gap-3 px-5 border-b border-stone-200">
            @if($business['logo'])
                <img src="{{ asset('storage/' . $business['logo']) }}" alt="" class="h-8 w-8 rounded object-cover">
            @else
                <span class="h-8 w-8 rounded bg-brand-700 text-white grid place-items-center font-bold" aria-hidden="true">{{ mb_substr($business['name'], 0, 1) }}</span>
            @endif
            <span class="font-semibold truncate">{{ $business['name'] }}</span>
        </div>
        <nav class="p-3 space-y-4 overflow-y-auto max-h-[calc(100vh-4rem)]" aria-label="Menu utama">
            @foreach($groups as $heading => $entries)
                @php $visible = array_filter($entries, fn ($m) => !$m[3] || auth()->user()->can($m[3])); @endphp
                @if($visible)
                    <div class="space-y-1">
                        @if($heading)<p class="px-3 pb-1 text-xs font-semibold uppercase tracking-wide text-stone-400">{{ $heading }}</p>@endif
                        @foreach($visible as $entry)
                            @php
                                [$label, $route, $pattern, $permission, $menuIcon] = $entry;
                                $locked = isset($entry[5]) && !\App\Support\Plan::has($entry[5]);
                            @endphp
                            <a href="{{ $locked ? route('plan.show', ['fitur' => $entry[5]]) : route($route) }}"
                               @class(['flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium',
                                       'bg-brand-50 text-brand-800' => request()->routeIs($pattern),
                                       'text-stone-400 hover:bg-stone-100' => $locked && !request()->routeIs($pattern),
                                       'text-stone-700 hover:bg-stone-100' => !$locked && !request()->routeIs($pattern)])
                               @if(request()->routeIs($pattern)) aria-current="page" @endif>
                                <x-dynamic-component :component="'heroicon-o-' . $menuIcon" @class(['h-5 w-5 shrink-0', 'text-brand-700' => request()->routeIs($pattern), 'text-stone-400' => !request()->routeIs($pattern)]) aria-hidden="true" />
                                <span class="flex-1">{{ $label }}</span>
                                @if($locked)<x-heroicon-s-lock-closed class="h-4 w-4 text-stone-400" aria-hidden="true" /><span class="sr-only">(paket {{ config('pos.plans.' . \App\Support\Plan::requiredFor($entry[5]) . '.label') }})</span>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </nav>
    </aside>
    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-black/30 md:hidden" aria-hidden="true"></div>

    <div class="flex-1 min-w-0">
        <header class="h-16 bg-white border-b border-stone-200 flex items-center justify-between gap-3 px-4 sm:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="open = true" class="md:hidden p-2 -ml-2 rounded-lg hover:bg-stone-100" aria-label="Buka menu">
                    <x-heroicon-o-bars-3 class="h-6 w-6" aria-hidden="true" />
                </button>
                @if($pageIcon)
                    <span class="h-9 w-9 shrink-0 rounded-lg bg-brand-50 text-brand-700 grid place-items-center" aria-hidden="true">
                        <x-dynamic-component :component="'heroicon-o-' . $pageIcon" class="h-5 w-5" />
                    </span>
                @endif
                <h1 class="font-semibold text-lg truncate">{{ $title ?? '' }}</h1>
            </div>
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('profile.edit') }}" class="flex items-center gap-2 rounded-lg px-3 py-2 hover:bg-stone-100">
                    <x-heroicon-o-user-circle class="h-5 w-5 text-stone-500" aria-hidden="true" />
                    <span class="hidden sm:inline">{{ auth()->user()->name }}</span><span class="sr-only sm:hidden">Profil {{ auth()->user()->name }}</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center gap-2 rounded-lg px-3 py-2 text-stone-600 hover:bg-stone-100">
                        <x-heroicon-o-arrow-left-start-on-rectangle class="h-5 w-5" aria-hidden="true" /><span class="hidden sm:inline">Keluar</span><span class="sr-only sm:hidden">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="p-4 sm:p-6 max-w-6xl">
            @can('settings.manage')
                @php
                    $ps = \App\Support\Plan::status();
                    $planLabel = config("pos.plans.{$ps['plan']}.label");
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
                    <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-950 px-4 py-3 text-sm flex flex-wrap items-center justify-between gap-2" role="status">
                        <span>{{ $notice }}</span>
                        <a href="{{ route('plan.show') }}" class="font-semibold underline">Paket & lisensi</a>
                    </div>
                @endif
            @endcan
            @if(session('ok'))
                <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm" role="status">{{ session('ok') }}</div>
            @endif
            @if(session('warn'))
                <div class="mb-4 rounded-lg bg-amber-50 border border-amber-300 text-amber-950 px-4 py-3 text-sm flex gap-2" role="status"><x-heroicon-o-exclamation-triangle class="h-5 w-5 shrink-0" aria-hidden="true" /><span>{{ session('warn') }}</span></div>
            @endif
            @if($errors->any())
                <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-900 px-4 py-3 text-sm" role="alert">{{ $errors->first() }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
