<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1f5242">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk · {{ $business['name'] }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans text-stone-900 antialiased">
    {{-- Phone: a green page with the logo on top and the form card overlapping it. Wide screens: one card, form on the left, green panel on the right. --}}
    <main class="relative isolate min-h-dvh overflow-hidden bg-gradient-to-b from-brand-900 via-brand-800 to-brand-600 md:bg-none md:bg-mint md:grid md:place-items-center md:p-8">
        <div class="pointer-events-none absolute -top-28 -right-24 -z-10 h-80 w-80 rounded-full bg-white/10 md:bg-brand-600/20" aria-hidden="true"></div>
        <div class="pointer-events-none absolute top-44 -left-28 -z-10 h-72 w-72 rounded-[46%_54%_58%_42%] bg-brand-500/30 md:top-auto md:bottom-[-5rem] md:bg-brand-500/25" aria-hidden="true"></div>
        <div class="pointer-events-none absolute bottom-24 -right-20 -z-10 h-56 w-56 rounded-[58%_42%_47%_53%] bg-kunyit-400/20 md:hidden" aria-hidden="true"></div>

        <div class="mx-auto flex min-h-dvh w-full max-w-md flex-col pb-[max(1.5rem,env(safe-area-inset-bottom))] md:min-h-0 md:max-w-4xl md:flex-row md:overflow-hidden md:rounded-[2rem] md:bg-white md:pb-0 md:shadow-frame">
            {{-- Brand: the business logo, or a plain icon until one is uploaded in Pengaturan usaha. --}}
            <section class="flex flex-col items-center px-6 pt-9 pb-14 text-center text-white md:order-2 md:w-[44%] md:justify-center md:bg-gradient-to-br md:from-brand-600 md:to-brand-900 md:px-10 md:py-14">
                <div class="grid h-20 w-20 place-items-center overflow-hidden rounded-full bg-white shadow-lg ring-4 ring-white/25 md:h-28 md:w-28">
                    @if($business['logo'])
                        <img src="{{ \App\Support\Tenancy::mediaUrl($business['logo']) }}" alt="" class="h-full w-full object-cover">
                    @else
                        <x-heroicon-o-building-storefront class="h-10 w-10 text-brand-700 md:h-14 md:w-14" aria-hidden="true" />
                    @endif
                </div>
                <h1 class="mt-4 text-2xl font-extrabold leading-tight tracking-tight md:text-3xl">{{ $business['name'] }}</h1>
                <p class="mt-1.5 text-sm text-white/80 md:mt-3 md:text-base">Selamat datang kembali.<br class="hidden md:block"> Masuk untuk mulai bekerja.</p>
            </section>

            <section class="relative -mt-8 mx-4 rounded-3xl bg-white p-6 shadow-frame md:order-1 md:mx-0 md:mt-0 md:flex md:flex-1 md:flex-col md:justify-center md:rounded-none md:p-12 md:shadow-none">
                {{ $slot }}
            </section>

            <p class="mt-6 text-center text-xs text-white/70 md:hidden">{{ config('pos.product.name') }}</p>
        </div>
    </main>
</body>
</html>
