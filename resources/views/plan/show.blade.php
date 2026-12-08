<x-app-layout title="Paket & lisensi" icon="sparkles">
    @php
        $plans = config('pos.plans');
        $current = $status['plan'];
        $source = ['demo' => 'mode demo', 'license' => 'lisensi', 'trial' => 'masa coba', 'free' => 'tanpa lisensi', 'platform' => 'admin pusat'][$status['source']];
        $limit = fn ($v) => $v === null ? 'tidak dibatasi' : $v;
        $wa = config('pos.product.vendor_whatsapp');
    @endphp
    <div class="grid gap-6 max-w-4xl">
        @if($asked)
            <div class="rounded-lg bg-amber-50 border border-amber-200 text-amber-950 px-4 py-3 text-sm">
                <strong>{{ config("pos.features.$asked.1") }}</strong> ada di paket {{ $plans[\App\Support\Plan::requiredFor($asked)]['label'] }} ke atas.
                Paket usaha ini sekarang {{ $plans[$current]['label'] }}.
            </div>
        @endif

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 grid sm:grid-cols-3 gap-4" aria-label="Paket sekarang">
            <div>
                <p class="text-xs text-stone-600">Paket sekarang</p>
                <p class="text-2xl font-bold">{{ $plans[$current]['label'] }}</p>
                <p class="text-sm text-stone-600">lewat {{ $source }}@if($status['grace']) · masa tenggang @endif</p>
            </div>
            <div>
                <p class="text-xs text-stone-600">Berlaku sampai</p>
                <p class="text-lg font-semibold">{{ $status['until'] && !$status['expired'] ? $status['until']->format('d/m/Y') : '-' }}</p>
                @if($status['license'])<p class="text-sm text-stone-600">{{ $status['license']['biz'] }} · {{ $status['license']['no'] }}</p>@endif
            </div>
            <div>
                <p class="text-xs text-stone-600">Dipakai</p>
                <p class="text-sm">Outlet aktif: <strong>{{ $outletCount }}</strong> dari {{ $limit($status['outlets']) }}</p>
                <p class="text-sm">Pengguna aktif: <strong>{{ $userCount }}</strong> dari {{ $limit($status['users']) }}</p>
                @if(($status['outlets'] && $outletCount > $status['outlets']) || ($status['users'] && $userCount > $status['users']))
                    <p class="text-sm text-red-700 mt-1">Melebihi paket: outlet/pengguna yang paling baru dijeda sampai paket dinaikkan.</p>
                @endif
            </div>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto" aria-labelledby="compare">
            <h2 id="compare" class="font-semibold px-5 pt-5">Isi tiap paket</h2>
            <table class="w-full text-sm mt-3 min-w-[520px]">
                <thead class="bg-stone-50 text-stone-600">
                    <tr><th class="px-5 py-2 text-left">Fitur</th>@foreach($plans as $key => $p)<th @class(['px-3 py-2', 'text-brand-800' => $key === $current])>{{ $p['label'] }}@if($key === $current)<span class="block text-xs font-normal">paket Anda</span>@endif</th>@endforeach</tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    <tr><td class="px-5 py-2">Kasir, struk, shift, stok, impor produk, unduh data</td>@foreach($plans as $p)<td class="px-3 py-2 text-center text-emerald-700 font-bold">✓</td>@endforeach</tr>
                    <tr><td class="px-5 py-2">Outlet</td>@foreach($plans as $key => $p)<td class="px-3 py-2 text-center">{{ $p['outlets'] ?? 'sesuai lisensi' }}</td>@endforeach</tr>
                    <tr><td class="px-5 py-2">Pengguna aktif</td>@foreach($plans as $p)<td class="px-3 py-2 text-center">{{ $p['users'] ?? 'tidak dibatasi' }}</td>@endforeach</tr>
                    @foreach(config('pos.features') as $key => [$min, $label])
                        <tr @class(['bg-amber-50' => $key === $asked])>
                            <td class="px-5 py-2">{{ $label }}</td>
                            @foreach($plans as $planKey => $p)
                                @php $on = \App\Support\Plan::rank($planKey) >= \App\Support\Plan::rank($min); @endphp
                                <td @class(['px-3 py-2 text-center', 'text-emerald-700 font-bold' => $on, 'text-stone-400' => !$on])>{{ $on ? '✓' : '–' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="px-5 py-3 text-xs text-stone-500">Paket {{ config('pos.product.name') }}. Turun paket atau lisensi habis: kasir tetap jalan dan data tidak pernah dihapus.</p>
        </section>

        @if($status['source'] === 'platform')
            <p class="text-sm text-stone-600">Hubungi admin pusat untuk mengganti atau memperpanjang paket usaha.</p>
        @elsecan('settings.manage')
            <form method="POST" action="{{ route('plan.license') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
                @csrf
                <h2 class="font-semibold">Pasang kode lisensi</h2>
                <p class="text-sm text-stone-600">Kode diberikan penjual setelah pembayaran. Tempel seluruhnya, diawali <code>POS1.</code> Alamat server ini: <strong>{{ \App\Support\Plan::host() }}</strong>.</p>
                <label for="license" class="sr-only">Kode lisensi</label>
                <textarea id="license" name="license" rows="3" required class="block w-full rounded-md border-stone-300 font-mono text-xs focus:border-brand-500 focus:ring-brand-500" spellcheck="false" autocomplete="off">{{ old('license') }}</textarea>
                <div class="flex flex-wrap items-center gap-3">
                    <x-primary-button>Pasang lisensi</x-primary-button>
                    @if($wa)<span class="text-sm text-stone-600">Beli atau perpanjang: WhatsApp <strong class="select-all">{{ $wa }}</strong></span>@endif
                </div>
            </form>
        @endif
    </div>
</x-app-layout>
