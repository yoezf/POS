@extends('platform.layout')
@section('title', 'Daftar UMKM')
@section('content')
    @php($statuses = ['active' => 'Aktif', 'suspended' => 'Dijeda', 'pending' => 'Belum siap'])
    <div class="page-head">
        <div><h1>Daftar UMKM</h1><p>Kelola akses dan paket setiap usaha.</p></div>
        <a class="button primary" href="{{ route('platform.create') }}"><x-heroicon-o-plus aria-hidden="true" /> Tambah UMKM</a>
    </div>
    <dl class="totals">
        <div><dt>Seluruh UMKM</dt><dd>{{ $counts->sum() }}</dd></div>
        @foreach($statuses as $key => $label)
            <div><dt>{{ $label }}</dt><dd>{{ $counts[$key] ?? 0 }}</dd></div>
        @endforeach
    </dl>
    <section class="panel" aria-label="Daftar usaha">
        <form method="get" action="{{ route('platform.index') }}" class="filters">
            <label>Cari usaha
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau kode usaha">
            </label>
            <label>Status
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach($statuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button secondary" type="submit">Tampilkan</button>
        </form>
        @if($tenants->isEmpty())
            <div class="empty">{{ request('q') || request('status') ? 'Tidak ada UMKM yang cocok.' : 'Belum ada UMKM. Pilih Tambah UMKM untuk membuat usaha pertama.' }}</div>
        @else
            <div class="table-scroll" tabindex="0" role="region" aria-label="Tabel UMKM">
                <table>
                    <thead><tr><th scope="col">Usaha</th><th scope="col">Status</th><th scope="col">Paket aktif</th><th scope="col">Berlaku sampai</th><th scope="col">Tindakan</th></tr></thead>
                    <tbody>
                    @foreach($tenants as $tenant)
                        @php($address = $tenant->url())
                        <tr>
                            <th scope="row">
                                {{ $tenant->name }}
                                @if($tenant->status === 'active' && $address)
                                    <a class="subdomain" href="{{ $address }}/login">{{ str($address)->after('://') }}</a>
                                @else
                                    <span class="subdomain">{{ $address ? str($address)->after('://') : 'Port uji belum diatur' }}</span>
                                @endif
                            </th>
                            <td class="tenant-status"><span class="badge {{ $tenant->status }}">{{ $statuses[$tenant->status] }}</span></td>
                            <td><span class="cell-label" aria-hidden="true">Paket aktif</span>{{ config('pos.plans.'.$tenant->effectivePlan().'.label') }}</td>
                            <td><span class="cell-label" aria-hidden="true">Berlaku sampai</span>{{ $tenant->plan_until?->format('d/m/Y') ?? '—' }} @if($tenant->planExpired())<small class="subdomain">Sudah berakhir</small>@endif</td>
                            <td class="tenant-action"><a href="{{ route('platform.edit', $tenant) }}" aria-label="Kelola {{ $tenant->name }}">Kelola</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($tenants->hasPages())
                <nav class="pager" aria-label="Halaman daftar UMKM">
                    @if($tenants->previousPageUrl())<a href="{{ $tenants->previousPageUrl() }}">Sebelumnya</a>@endif
                    <span>Halaman {{ $tenants->currentPage() }} dari {{ $tenants->lastPage() }}</span>
                    @if($tenants->nextPageUrl())<a href="{{ $tenants->nextPageUrl() }}">Berikutnya</a>@endif
                </nav>
            @endif
        @endif
    </section>
@endsection
