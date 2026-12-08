<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · Admin pusat Hormone Growth</title>
    <link rel="stylesheet" href="{{ asset('css/platform.css') }}">
</head>
<body>
<header class="masthead">
    <div class="masthead-inner">
        <a class="brand" href="{{ route('platform.index') }}">
            <span class="brand-mark"><x-heroicon-o-building-storefront aria-hidden="true" /></span>
            <span>Hormone Growth <small>Admin pusat</small></span>
        </a>
        @auth('platform')
            <form method="post" action="{{ route('platform.logout') }}">
                @csrf
                <button class="text-button" type="submit"><x-heroicon-o-arrow-right-on-rectangle aria-hidden="true" /> Keluar</button>
            </form>
        @endauth
    </div>
</header>
<main class="shell @yield('shell')">
    @if(session('status'))
        <div class="alert success" role="status">{{ session('status') }}</div>
    @endif
    @if($errors->any())
        <div class="alert error" role="alert">
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>
</body>
</html>
