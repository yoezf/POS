@extends('platform.layout')

@section('title', $tenant->exists ? 'Kelola UMKM' : 'Tambah UMKM')

@section('content')
    @php
        $ipPreview = \App\Support\TenantAddress::usesIp();
        $address = $tenant->exists ? $tenant->url() : null;
    @endphp
    <a class="back" href="{{ route('platform.index') }}"><x-heroicon-o-arrow-left aria-hidden="true" /> Daftar UMKM</a>
    <div class="page-head">
        <div>
            <h1>{{ $tenant->exists ? $tenant->name : 'Tambah UMKM' }}</h1>
            @if($tenant->exists)
                @if($tenant->status === 'active' && $address)
                    <p><a href="{{ $address }}/login">{{ $address }}/login</a></p>
                @else
                    <p>{{ $address ?? 'Port uji belum diatur.' }}</p>
                @endif
            @endif
        </div>
        @if($tenant->exists)
            <span class="badge {{ $tenant->status }}">{{ ['active' => 'Aktif', 'suspended' => 'Dijeda', 'pending' => 'Belum siap'][$tenant->status] }}</span>
        @endif
    </div>
    <div class="editor">
        <section class="panel inset">
            <h2>{{ $tenant->exists ? 'Identitas dan paket' : 'Usaha dan paket awal' }}</h2>
            <form method="post" action="{{ $tenant->exists ? route('platform.update', $tenant) : route('platform.store') }}" class="fields">
                @csrf
                @if($tenant->exists) @method('PATCH') @endif
                <label>Nama usaha <input name="name" value="{{ old('name', $tenant->name) }}" maxlength="100" required></label>
                @unless($tenant->exists)
                    <label>{{ $ipPreview ? 'Kode UMKM' : 'Subdomain' }}
                        <input name="slug" value="{{ old('slug') }}" maxlength="40" pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="kedai-baru" required>
                        @if($ipPreview && $availablePorts === null)
                            <small>Gunakan kode yang sudah memiliki port pada konfigurasi server.</small>
                        @elseif(!$ipPreview)
                            <small>Alamat usaha berakhiran .{{ config('tenancy.domain') }}.</small>
                        @endif
                    </label>
                    @if($ipPreview && $availablePorts !== null)
                        <label>Port akses IP
                            <select name="preview_port">
                                <option value="">Otomatis</option>
                                @foreach($availablePorts as $port)
                                    <option value="{{ $port }}" @selected((string) old('preview_port') === (string) $port)>{{ $port }}</option>
                                @endforeach
                            </select>
                            @if($availablePorts)
                                <small>Otomatis memilih port kosong. Alamat login tampil setelah UMKM dibuat.</small>
                            @else
                                <small>Semua port uji terpakai.</small>
                            @endif
                        </label>
                    @endif
                @endunless
                <label>Paket
                    <select name="plan">
                        @foreach(config('pos.plans') as $key => $plan)
                            <option value="{{ $key }}" @selected(old('plan', $tenant->plan) === $key)>{{ $plan['label'] }}</option>
                        @endforeach
                    </select>
                </label>
                <div class="pair">
                    <label>Berlaku sampai
                        <input type="date" name="plan_until" value="{{ old('plan_until', $tenant->plan_until?->toDateString()) }}">
                        <small>Wajib untuk Usaha dan Pro.</small>
                    </label>
                    <label>Batas outlet Pro
                        <input type="number" name="outlet_limit" value="{{ old('outlet_limit', $tenant->outlet_limit) }}" min="1" max="1000">
                        <small>Gratis dan Usaha memakai satu outlet.</small>
                    </label>
                </div>
                @unless($tenant->exists)
                    <h2>Akun pemilik</h2>
                    @include('platform.owner-fields')
                @endunless
                <button type="submit" class="button primary">{{ $tenant->exists ? 'Simpan perubahan' : 'Buat UMKM' }}</button>
            </form>
        </section>
        @if($tenant->exists)
            <section class="panel inset access">
                @if($tenant->status === 'pending')
                    <h2>Ulangi penyiapan</h2>
                    <p>Siapkan database dan akun pemilik agar usaha dapat dibuka.</p>
                    <form method="post" class="fields" action="{{ route('platform.retry', $tenant) }}">
                        @csrf
                        @include('platform.owner-fields')
                        <button type="submit" class="button secondary">Siapkan UMKM</button>
                    </form>
                @else
                    <h2>Akses usaha</h2>
                    <p>{{ $tenant->status === 'active' ? 'Jeda akses untuk menghentikan penggunaan sementara. Data usaha tetap tersimpan.' : 'Aktifkan kembali agar pemilik dan staf bisa masuk.' }}</p>
                    <form method="post" action="{{ route('platform.access', $tenant) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ $tenant->status === 'active' ? 'suspended' : 'active' }}">
                        <button type="submit" class="button {{ $tenant->status === 'active' ? 'warning' : 'secondary' }}">{{ $tenant->status === 'active' ? 'Jeda akses' : 'Aktifkan akses' }}</button>
                    </form>
                @endif
            </section>
        @endif
    </div>
@endsection
