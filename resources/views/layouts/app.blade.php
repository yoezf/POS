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
    $menu = [
        ['Dasbor', 'dashboard', 'dashboard', null],
        ['Kasir', 'pos.show', 'pos.*', 'pos.sell'],
        ['Penjualan', 'sales.index', 'sales.*', 'sales.view'],
        ['Shift', 'shift.show', 'shift.*', 'shift.manage'],
        ['Produk', 'products.index', 'products.*', 'products.manage'],
        ['Kategori', 'categories.index', 'categories.*', 'products.manage'],
        ['Satuan', 'units.index', 'units.*', 'products.manage'],
        ['Stok', 'stock.index', 'stock.*', 'stock.view'],
        ['Outlet', 'outlets.index', 'outlets.*', 'outlets.manage'],
        ['Pengguna', 'users.index', 'users.*', 'users.manage'],
        ['Peran & izin', 'roles.index', 'roles.*', 'roles.manage'],
        ['Pengaturan usaha', 'settings.edit', 'settings.*', 'settings.manage'],
    ];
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
        <nav class="p-3 space-y-1" aria-label="Menu utama">
            @foreach($menu as [$label, $route, $pattern, $permission])
                @if(!$permission || auth()->user()->can($permission))
                    <a href="{{ route($route) }}"
                       @class(['block rounded-lg px-3 py-2.5 text-sm font-medium',
                               'bg-brand-50 text-brand-800' => request()->routeIs($pattern),
                               'text-stone-700 hover:bg-stone-100' => !request()->routeIs($pattern)])
                       @if(request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                @endif
            @endforeach
        </nav>
    </aside>
    <div x-show="open" x-cloak @click="open = false" class="fixed inset-0 z-30 bg-black/30 md:hidden" aria-hidden="true"></div>

    <div class="flex-1 min-w-0">
        <header class="h-16 bg-white border-b border-stone-200 flex items-center justify-between gap-3 px-4 sm:px-6">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="open = true" class="md:hidden p-2 -ml-2 rounded-lg hover:bg-stone-100" aria-label="Buka menu">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <h1 class="font-semibold text-lg truncate">{{ $title ?? '' }}</h1>
            </div>
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('profile.edit') }}" class="rounded-lg px-3 py-2 hover:bg-stone-100">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 text-stone-600 hover:bg-stone-100">Keluar</button>
                </form>
            </div>
        </header>

        <main class="p-4 sm:p-6 max-w-6xl">
            @if(session('ok'))
                <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 text-sm" role="status">{{ session('ok') }}</div>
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
