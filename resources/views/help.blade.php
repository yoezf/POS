<x-app-layout title="Panduan">
    @php
        // A link when the reader may open that page, else just the name in bold.
        $needs = ['products.index' => 'products.manage', 'products.import' => 'products.manage', 'units.index' => 'products.manage',
            'outlets.index' => 'outlets.manage', 'users.index' => 'users.manage', 'settings.edit' => 'settings.manage', 'device.test' => null];
        $link = fn (string $route, string $label) => ($needs[$route] === null || auth()->user()->can($needs[$route]))
            ? '<a href="' . e(route($route)) . '" class="text-brand-700 font-medium hover:underline">' . e($label) . '</a>'
            : '<strong>' . e($label) . '</strong>';
    @endphp
    <div class="max-w-3xl space-y-4 text-sm leading-relaxed [&_h2]:text-base [&_h2]:font-semibold [&_ol]:list-decimal [&_ol]:ms-5 [&_ol]:space-y-1 [&_ul]:list-disc [&_ul]:ms-5 [&_ul]:space-y-1">
        <nav class="bg-white border border-stone-100 rounded-2xl shadow-card p-4" aria-label="Isi panduan">
            <p class="font-semibold mb-1">Isi</p>
            <ul class="!list-none !ms-0 flex flex-wrap gap-x-4 gap-y-1">
                @can('settings.manage')<li><a href="#mulai" class="text-brand-700 hover:underline">Mulai pertama kali</a></li>@endcan
                @can('pos.sell')<li><a href="#kasir" class="text-brand-700 hover:underline">Kasir</a></li>@endcan
                @can('kitchen.view')<li><a href="#dapur" class="text-brand-700 hover:underline">Dapur</a></li>@endcan
                @canany(['purchases.manage', 'stock.count', 'stock.transfer'])<li><a href="#stok" class="text-brand-700 hover:underline">Stok</a></li>@endcanany
                @can('reports.sales')<li><a href="#laporan" class="text-brand-700 hover:underline">Laporan</a></li>@endcan
                <li><a href="#masalah" class="text-brand-700 hover:underline">Kalau ada masalah</a></li>
            </ul>
        </nav>

        @can('settings.manage')
        <section id="mulai" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-2">
            <h2>Mulai pertama kali (pemilik)</h2>
            <ol>
                <li>Isi nama usaha, metode bayar, dan ukuran kertas struk di {!! $link('settings.edit', 'Pengaturan usaha') !!}.</li>
                <li>Periksa {!! $link('units.index', 'Satuan') !!}. Tambahkan yang belum ada, misalnya Botol atau Pack.</li>
                <li>Masukkan produk satu per satu di {!! $link('products.index', 'Produk') !!}, atau sekaligus lewat {!! $link('products.import', 'Impor dari Excel') !!}.</li>
                <li>Buat <strong>bahan</strong> (gula, susu, cup), lalu isi <strong>resep</strong> di setiap menu supaya stok bahan berkurang otomatis dan HPP terhitung.</li>
                <li>Tambahkan {!! $link('outlets.index', 'Outlet') !!} lain kalau ada, lalu {!! $link('users.index', 'Pengguna') !!} untuk kasir, dapur, dan gudang. Setiap orang punya akunnya sendiri.</li>
                <li>Isi stok awal: pembelian pertama, atau hitung stok.</li>
                <li>Coba printer dan tablet di {!! $link('device.test', 'Tes perangkat') !!}, lalu lakukan satu transaksi uji dan batalkan.</li>
            </ol>
        </section>
        @endcan

        @can('pos.sell')
        <section id="kasir" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-2">
            <h2>Kasir</h2>
            <ol>
                <li><strong>Buka shift</strong>: isi uang modal yang ada di laci.</li>
                <li>Ketuk menu untuk menambah ke keranjang. Topping dan catatan (misalnya "tidak pedas") dipilih saat menu diketuk.</li>
                <li><strong>Simpan bill</strong> untuk pelanggan yang bayar belakangan (meja, nama). Pesanan langsung terkirim ke dapur.</li>
                <li><strong>Bayar</strong>: pilih metode. Satu nota bisa dibayar dengan dua metode, misalnya sebagian tunai dan sebagian QRIS. <strong>Split bill</strong> memisahkan item ke nota lain.</li>
                <li>Setelah bayar: cetak struk, kirim lewat Bluetooth, atau kirim ke WhatsApp pelanggan.</li>
                <li>Internet putus? Tetap jualan. Transaksi disimpan di perangkat dan dikirim otomatis saat tersambung lagi.</li>
                <li><strong>Tutup shift</strong>: hitung uang di laci lalu isi jumlahnya. Sistem baru menunjukkan lebih/kurang setelah disimpan.</li>
            </ol>
            <p class="text-stone-600">Salah transaksi? Buka menu Penjualan, pilih notanya, lalu Batalkan dengan alasan. Stok bahannya kembali. Pembatalan butuh izin dari pemilik.</p>
        </section>
        @endcan

        @can('kitchen.view')
        <section id="dapur" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-2">
            <h2>Dapur</h2>
            <ul>
                <li>Buka <strong>Layar Dapur</strong> di tablet. Pesanan baru muncul sendiri dengan bunyi. Ketuk layar sekali supaya browser mengizinkan suara.</li>
                <li>Ketuk <strong>Siap</strong> kalau pesanan sudah jadi. Salah ketuk? Kembalikan dari daftar yang sudah siap.</li>
                <li>Tambahan pesanan dari bill yang sama datang sebagai tiket baru, hanya berisi tambahannya.</li>
            </ul>
        </section>
        @endcan

        @canany(['purchases.manage', 'stock.count', 'stock.transfer'])
        <section id="stok" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-2">
            <h2>Stok</h2>
            <ul>
                <li><strong>Pembelian</strong>: catat setiap belanja. Satuan beli boleh beda (beli 5000 gram, stok tercatat 5 kg). Harga beli terbaru menjadi HPP.</li>
                <li><strong>Transfer</strong>: kirim dari gudang ke outlet. Outlet penerima mengisi jumlah yang benar-benar datang lalu menekan Terima.</li>
                <li><strong>Hitung stok</strong>: hitung barang di tempat tanpa melihat angka sistem. Selisihnya muncul setelah disimpan. Lakukan rutin, misalnya tiap minggu.</li>
                <li><strong>Barang keluar</strong>: catat yang rusak, basi, tumpah, atau dicicip, supaya stok dan laba rugi tetap benar.</li>
            </ul>
        </section>
        @endcanany

        @can('reports.sales')
        <section id="laporan" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-2">
            <h2>Laporan</h2>
            <ul>
                <li><strong>Dasbor</strong>: penjualan hari ini dibanding kemarin.</li>
                <li><strong>Laporan penjualan</strong>: per hari dan per metode bayar. Cocokkan total QRIS dengan mutasi rekening.</li>
                <li><strong>Menu terlaris</strong>: jumlah terjual dan margin tiap menu. Menu dengan margin kecil perlu dicek resep atau harganya.</li>
                @can('reports.finance')<li><strong>Laba rugi</strong>: penjualan dikurangi HPP, barang keluar, dan selisih stok. Biaya sewa, gaji, dan listrik belum termasuk.</li>@endcan
                <li>Semua laporan bisa diunduh untuk Excel dengan tombol <strong>Unduh Excel (CSV)</strong>.</li>
            </ul>
        </section>
        @endcan

        <section id="masalah" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-2">
            <h2>Kalau ada masalah</h2>
            <dl class="space-y-2">
                <div><dt class="font-medium">"Halaman kedaluwarsa" saat menyimpan</dt><dd class="text-stone-600">Halaman terlalu lama terbuka. Muat ulang, lalu ulangi.</dd></div>
                <div><dt class="font-medium">Struk Bluetooth tidak keluar</dt><dd class="text-stone-600">Pastikan aplikasi RawBT terpasang dan sudah tersambung ke printer. Coba dulu di {!! $link('device.test', 'Tes perangkat') !!}.</dd></div>
                <div><dt class="font-medium">Struk terpotong atau terlipat</dt><dd class="text-stone-600">Ukuran kertas di Pengaturan usaha tidak sama dengan printer (58 atau 80 mm).</dd></div>
                <div><dt class="font-medium">Lupa kata sandi</dt><dd class="text-stone-600">Minta pemilik membuat kata sandi baru di menu Pengguna.</dd></div>
                <div><dt class="font-medium">Stok minus</dt><dd class="text-stone-600">Ada pembelian yang belum dicatat, atau resepnya salah. Catat pembeliannya, lalu hitung stok.</dd></div>
            </dl>
        </section>
    </div>
</x-app-layout>
