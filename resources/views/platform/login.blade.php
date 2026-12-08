@extends('platform.layout')
@section('title', 'Masuk')
@section('shell', 'narrow')
@section('content')
    <section class="panel login">
        <h1>Masuk ke admin pusat</h1>
        <form method="post" action="{{ route('platform.authenticate') }}" class="fields">
            @csrf
            <label>Nama pengguna
                <input name="username" value="{{ old('username') }}" required autocomplete="username" autofocus>
            </label>
            <label>Kata sandi
                <input type="password" name="password" required autocomplete="current-password">
            </label>
            <button type="submit" class="button primary">Masuk</button>
        </form>
    </section>
@endsection
