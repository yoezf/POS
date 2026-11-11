<x-app-layout title="Panduan Awal" icon="sparkles">
    @if(session('setup_done'))
        <div class="max-w-2xl">
            <h2 class="text-xl font-semibold">Siap jualan</h2>
            <p class="text-stone-600 mt-1 mb-4">Pengaturan dasar tersimpan. Langkah berikutnya sebelum transaksi pertama:</p>
            <ol class="space-y-2">
                <li><a href="{{ route('users.create') }}" class="block bg-white border border-stone-100 rounded-2xl shadow-card px-4 py-3 hover:border-brand-300">
                    <b>1. Buat akun kasir</b><span class="block text-sm text-stone-600">Satu akun per kasir, supaya shift dan selisih uang tercatat per orang.</span></a></li>
                <li><a href="{{ route('outlets.index') }}" class="block bg-white border border-stone-100 rounded-2xl shadow-card px-4 py-3 hover:border-brand-300">
                    <b>2. Tambah outlet lain</b><span class="block text-sm text-stone-600">Lewati bila usaha Anda hanya punya satu outlet.</span></a></li>
                <li class="block bg-white border border-dashed border-stone-300 rounded-xl px-4 py-3 text-stone-500">
                    <b>3. Produk, topping, dan kasir</b><span class="block text-sm">Tersedia di tahap berikutnya.</span></li>
            </ol>
            <p class="mt-4"><a href="{{ route('dashboard') }}" class="text-brand-700 font-medium hover:underline">Ke dasbor</a></p>
        </div>
    @else
        <p class="text-stone-600 mb-4 max-w-2xl">Isi sekali saja, sekitar 3 menit. Semua bisa diubah lagi di menu Pengaturan usaha dan Outlet.</p>
        <form method="POST" action="{{ route('setup.store') }}" enctype="multipart/form-data" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-6 max-w-2xl">
            @csrf
            @include('settings._business')
            <fieldset class="space-y-4">
                <legend class="font-semibold mb-1">Outlet pertama</legend>
                <div>
                    <x-input-label for="outlet_name" value="Nama outlet *" />
                    <x-text-input id="outlet_name" name="outlet_name" class="mt-1 block w-full" required maxlength="100" :value="old('outlet_name', $outlet->name)" placeholder="mis. Outlet Pusat" />
                </div>
                <div>
                    <x-input-label for="outlet_address" value="Alamat (tercetak di struk)" />
                    <x-text-input id="outlet_address" name="outlet_address" class="mt-1 block w-full" maxlength="255" :value="old('outlet_address', $outlet->address)" />
                </div>
                <div>
                    <x-input-label for="outlet_phone" value="Telepon / WhatsApp" />
                    <x-text-input id="outlet_phone" name="outlet_phone" class="mt-1 block w-full" inputmode="tel" maxlength="30" :value="old('outlet_phone', $outlet->phone)" />
                </div>
            </fieldset>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <x-primary-button class="py-3">Simpan dan lanjut</x-primary-button>
                <button type="submit" form="setup-skip" class="text-sm text-stone-600 hover:underline">Lewati, atur sendiri nanti</button>
            </div>
        </form>
        <form id="setup-skip" method="POST" action="{{ route('setup.skip') }}">@csrf</form>
    @endif
</x-app-layout>
