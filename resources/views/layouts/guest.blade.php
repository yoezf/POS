<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · {{ $business['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-stone-900 antialiased bg-canvas">
    <div class="min-h-screen flex flex-col justify-center items-center px-4 py-8">
        <div class="flex items-center gap-3 mb-6">
            @if($business['logo'])
                <img src="{{ asset('storage/' . $business['logo']) }}" alt="" class="h-12 w-12 rounded-lg object-cover">
            @else
                <span class="h-12 w-12 rounded-xl bg-brand-600 text-white grid place-items-center text-xl font-bold" aria-hidden="true">{{ mb_substr($business['name'], 0, 1) }}</span>
            @endif
            <span class="text-xl font-bold tracking-tight">{{ $business['name'] }}</span>
        </div>
        <div class="w-full max-w-sm px-6 py-6 bg-white shadow-sm border border-stone-200 rounded-xl">
            {{ $slot }}
        </div>
        <p class="mt-6 text-xs text-stone-500">{{ config('pos.product.name') }}</p>
    </div>
</body>
</html>
