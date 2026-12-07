<x-app-layout title="Panduan Awal" icon="building-storefront">
    @if(session('setup_done'))
        <div class="mx-auto max-w-4xl space-y-6 pb-5">
            <section class="rounded-2xl bg-brand-800 p-5 text-white sm:p-8" aria-labelledby="setup-ready">
                <p class="flex items-center gap-2 text-sm font-semibold text-brand-100" role="status">
                    <x-heroicon-o-check-circle class="h-5 w-5 shrink-0" aria-hidden="true" />
                    Pengaturan tersimpan
                </p>
                <h2 id="setup-ready" class="mt-3 text-2xl font-extrabold tracking-tight sm:text-3xl">Siapkan penjualan pertama</h2>
                @can('products.manage')
                    <p class="mt-2 max-w-prose text-sm leading-relaxed text-brand-50 sm:text-base">Tambahkan produk dan harga jual, lalu buka kasir untuk mencoba transaksi pertama.</p>
                @endcan
                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-3">
                    @can('products.manage')
                        <a href="{{ route('products.create') }}" class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-white px-4 text-sm font-bold text-brand-900 hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                            <x-heroicon-o-plus class="h-5 w-5" aria-hidden="true" />
                            Tambah produk
                        </a>
                    @endcan
                    <a href="{{ route('dashboard') }}" class="inline-flex min-h-11 items-center rounded-md text-sm font-semibold text-white underline decoration-brand-300 underline-offset-4 hover:decoration-white focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">Ke dasbor</a>
                </div>
            </section>

            @canany(['users.manage', 'outlets.manage'])
                <section aria-labelledby="setup-options">
                    <h3 id="setup-options" class="mb-2 px-1 text-sm font-bold text-stone-700">Pengaturan tambahan</h3>
                    <div class="divide-y divide-stone-200 rounded-xl border border-stone-200 bg-white">
                        @can('users.manage')
                            <a href="{{ route('users.create') }}" class="group flex min-h-14 items-center gap-3 rounded-t-xl px-4 py-3 hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600">
                                <x-heroicon-o-user-plus class="h-5 w-5 shrink-0 text-brand-700" aria-hidden="true" />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold">Buat akun kasir</span>
                                    <span class="block text-sm text-stone-600">Catat shift dan selisih kas per orang.</span>
                                </span>
                                <x-heroicon-o-chevron-right class="h-4 w-4 shrink-0 text-stone-500 group-hover:text-brand-700" aria-hidden="true" />
                            </a>
                        @endcan
                        @can('outlets.manage')
                            <a href="{{ route('outlets.index') }}" class="group flex min-h-14 items-center gap-3 rounded-b-xl px-4 py-3 hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600">
                                <x-heroicon-o-building-storefront class="h-5 w-5 shrink-0 text-brand-700" aria-hidden="true" />
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-bold">Kelola outlet</span>
                                    <span class="block text-sm text-stone-600">Lihat outlet pertama atau tambahkan cabang.</span>
                                </span>
                                <x-heroicon-o-chevron-right class="h-4 w-4 shrink-0 text-stone-500 group-hover:text-brand-700" aria-hidden="true" />
                            </a>
                        @endcan
                    </div>
                </section>
            @endcanany
        </div>
    @else
        <div class="mx-auto max-w-4xl space-y-5 pb-5">
            <header class="px-1 pt-1">
                <h2 class="text-2xl font-extrabold tracking-tight text-brand-900 sm:text-3xl">Siapkan kasir pertama</h2>
                <p class="mt-2 max-w-prose text-sm leading-relaxed text-stone-600 sm:text-base">Isi data usaha dan outlet, pilih cara bayar, lalu atur struk. Pengaturan ini bisa diubah kapan saja.</p>
            </header>
            <form method="POST" action="{{ route('setup.store') }}" enctype="multipart/form-data" class="rounded-2xl border border-stone-200 bg-white shadow-card">
                @csrf
                <div class="grid divide-y divide-stone-200 lg:grid-cols-2 lg:divide-x lg:divide-y-0">
                    <div class="min-w-0 divide-y divide-stone-200">
                        <div class="p-4 sm:p-6">
                            @include('settings._business-identity')
                        </div>
                        <div class="p-4 sm:p-6">
                            <fieldset class="min-w-0 space-y-4">
                                <legend class="mb-2 font-bold text-stone-900">Outlet pertama</legend>
                                <div>
                                    <x-input-label for="outlet_name" value="Nama outlet *" />
                                    <x-text-input id="outlet_name" name="outlet_name" class="mt-1 block w-full" required maxlength="100"
                                        :value="old('outlet_name', $outlet->name)" placeholder="Outlet Pusat"
                                        :aria-invalid="$errors->has('outlet_name') ? 'true' : 'false'" />
                                    <x-input-error :messages="$errors->get('outlet_name')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="outlet_address" value="Alamat di struk (opsional)" />
                                    <x-text-input id="outlet_address" name="outlet_address" class="mt-1 block w-full" maxlength="255"
                                        autocomplete="street-address" :value="old('outlet_address', $outlet->address)" />
                                    <x-input-error :messages="$errors->get('outlet_address')" class="mt-1" />
                                </div>
                                <div>
                                    <x-input-label for="outlet_phone" value="Telepon atau WhatsApp (opsional)" />
                                    <x-text-input id="outlet_phone" name="outlet_phone" type="tel" class="mt-1 block w-full" maxlength="30"
                                        autocomplete="tel" :value="old('outlet_phone', $outlet->phone)" />
                                    <x-input-error :messages="$errors->get('outlet_phone')" class="mt-1" />
                                </div>
                            </fieldset>
                        </div>
                    </div>
                    <div class="min-w-0 divide-y divide-stone-200">
                        <div class="p-4 sm:p-6">
                            @include('settings._payment-methods')
                        </div>
                        <div class="p-4 sm:p-6">
                            @include('settings._receipt')
                        </div>
                    </div>
                </div>
                <div class="flex flex-col gap-2 rounded-b-2xl border-t border-stone-200 bg-brand-50/60 p-4 sm:flex-row sm:items-center sm:gap-4 sm:px-6">
                    <x-primary-button class="min-h-11 justify-center">Simpan dan lanjut</x-primary-button>
                    <button type="submit" form="setup-skip" class="min-h-11 rounded-lg px-3 text-sm font-semibold text-stone-700 hover:bg-brand-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand-600">Atur nanti</button>
                </div>
            </form>
            <form id="setup-skip" method="POST" action="{{ route('setup.skip') }}">@csrf</form>
        </div>
    @endif
</x-app-layout>
