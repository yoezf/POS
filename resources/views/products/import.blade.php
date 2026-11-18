<x-app-layout title="Impor produk" icon="arrow-up-tray">
    <div class="grid gap-6 max-w-3xl">
        @if(session('importErrors'))
            <div class="rounded-lg bg-red-50 border border-red-200 text-red-900 px-4 py-3 text-sm" role="alert">
                <p class="font-semibold">Belum ada yang disimpan. Perbaiki baris berikut lalu unggah lagi:</p>
                <ul class="list-disc ms-5 mt-2 space-y-1">
                    @foreach(session('importErrors') as $e)<li>{{ $e }}</li>@endforeach
                </ul>
            </div>
        @endif

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <h2 class="font-semibold">1. Unduh file contoh</h2>
            <p class="text-sm text-stone-600">Buka di Excel atau Google Sheets, ganti contohnya dengan produk Anda, lalu simpan sebagai <strong>CSV</strong> (Excel: File › Save As › CSV).</p>
            <a href="{{ route('products.import.template') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50">
                <x-heroicon-o-arrow-down-tray class="h-4 w-4" aria-hidden="true" />contoh-impor-produk.csv
            </a>
            <details class="text-sm">
                <summary class="cursor-pointer font-medium text-brand-700">Arti setiap kolom</summary>
                <dl class="mt-2 grid sm:grid-cols-[10rem_1fr] gap-x-4 gap-y-1 text-stone-700">
                    <dt class="font-mono">nama *</dt><dd>Nama produk. Kalau namanya sudah ada, produk itu yang diperbarui.</dd>
                    <dt class="font-mono">jenis</dt><dd>menu, topping, atau bahan. Kosong = menu.</dd>
                    <dt class="font-mono">kategori</dt><dd>Dibuat otomatis kalau belum ada.</dd>
                    <dt class="font-mono">satuan *</dt><dd>Salah satu satuan di menu Satuan, misalnya Pcs, Cup, Kg, Gram, Liter.</dd>
                    <dt class="font-mono">harga_jual</dt><dd>Boleh 18000 atau 18.000. Tidak dipakai untuk bahan.</dd>
                    <dt class="font-mono">hpp</dt><dd>Harga beli per satuan. Menu yang punya resep menghitung HPP dari resepnya.</dd>
                    <dt class="font-mono">sku</dt><dd>Kode produk (opsional). Kalau diisi, produk dicocokkan lewat kode ini.</dd>
                    <dt class="font-mono">barcode</dt><dd>Kode pada kemasan (opsional), dipindai kasir lewat kamera. Tidak boleh kembar. Kode 13 angka harus EAN-13 yang benar. Sel kosong tidak menghapus barcode yang sudah ada.</dd>
                    <dt class="font-mono">stok_dihitung</dt><dd>ya atau tidak. Menu dari resep isi tidak, stoknya lewat bahan.</dd>
                    <dt class="font-mono">ke_dapur</dt><dd>ya atau tidak: menu ini muncul di Layar Dapur.</dd>
                    <dt class="font-mono">stok_minimum</dt><dd>Batas peringatan stok menipis.</dd>
                    <dt class="font-mono">stok_awal</dt><dd>Hanya untuk produk baru, masuk ke outlet yang dipilih di bawah. Desimal pakai koma: 2,5.</dd>
                </dl>
            </details>
        </section>

        <form method="POST" action="{{ route('products.import.store') }}" enctype="multipart/form-data" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4">
            @csrf
            <h2 class="font-semibold">2. Unggah file</h2>
            <div>
                <x-input-label for="file" value="File CSV *" />
                <input id="file" name="file" type="file" accept=".csv,text/csv" required class="mt-1 block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-800">
            </div>
            <div>
                <x-input-label for="outlet" value="Stok awal masuk ke" />
                <select id="outlet" name="outlet" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Tidak mengisi stok awal</option>
                    @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($loop->first)>{{ $o->name }}</option>@endforeach
                </select>
            </div>
            <p class="text-sm text-stone-600">Semua baris diperiksa dulu. Kalau ada satu saja yang salah, tidak ada yang disimpan.</p>
            <x-primary-button class="gap-2"><x-heroicon-o-arrow-up-tray class="h-4 w-4" aria-hidden="true" />Impor</x-primary-button>
        </form>
    </div>
</x-app-layout>
