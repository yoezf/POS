## Kasir: berjualan
Buka menu Kasir. Pertama buka shift dan isi uang modal yang ada di laci. Ketuk menu untuk memasukkan ke keranjang; topping dan catatan (misalnya "tidak pedas") dipilih saat menu diketuk. Tekan Bayar, pilih cara bayar, lalu cetak struk, kirim lewat Bluetooth, atau kirim ke WhatsApp pelanggan. Satu nota bisa dibayar dengan dua cara, misalnya sebagian tunai dan sebagian QRIS. Kembalian hanya bisa dari uang tunai. Di bawah keranjang ada centang "Kenakan service" dan "Kenakan PB1" (persennya dari pengaturan outlet); keduanya kosong secara bawaan di setiap nota baru, dan hanya yang dicentang yang dipungut. Opsi Bungkus/takeaway hanya label untuk dapur dan otomatis melepas centang service. Tombol ikon foto di kasir menampilkan atau menyembunyikan foto menu.

## Kasir: internet putus (offline)
Kasir tetap bisa berjualan tanpa internet. Penjualan disimpan di perangkat dan dikirim otomatis saat internet kembali, dengan nomor "Tersimpan offline". Penjualan yang ditolak server tampil sebagai gagal dan bisa dihapus dari perangkat. Saat offline, foto menu tidak bisa dimuat (tampil ikon) dan diskon di atas batas yang butuh PIN atasan tidak bisa dipakai.

## Scan barcode produk (HP atau tablet)
Di kasir tekan tombol Scan (ikon QR di samping kolom cari). Kamera terbuka layar penuh; arahkan ke barcode produk, dan menu masuk ke keranjang dengan bunyi pendek. Kamera tetap terbuka untuk scan berikutnya; tekan Selesai untuk kembali. Barcode yang ditahan di depan kamera dihitung sekali; jauhkan sekitar dua detik lalu tunjukkan lagi untuk menambah satu unit (atau tekan + di keranjang). Menu bertopping membuka pilihan topping. Kode yang tidak ada di menu menampilkan pesan merah. Kode juga bisa diketik di kolom bawah dialog bila kamera sulit membaca. Scanner barcode fisik (kabel atau Bluetooth) yang bekerja seperti keyboard juga bisa dipakai: scan ke kolom cari. Barcode produk diisi di form Produk (kolom Barcode); tombol Buat barcode membuat kode toko sendiri (EAN-13 berawalan 2) untuk produk yang belum punya, yang bisa dicetak dan ditempel. Kode 13 angka harus EAN-13 yang digit terakhirnya benar, bila tidak, ditolak karena tidak akan terbaca. Kamera di browser hanya jalan lewat alamat HTTPS; lewat alamat http:// biasa kamera diblokir dan kode harus diketik atau memakai scanner fisik. Pembaca barcode bawaan Chrome dipakai bila ada; iPhone dan iPad memakai pembaca cadangan yang dimuat saat dibutuhkan.

## Open bill dan bagi tagihan (paket Usaha ke atas)
Simpan bill untuk pelanggan yang bayar belakangan (nama atau nomor meja). Pesanan langsung terkirim ke dapur saat disimpan. Bayar nanti dari daftar bill. Bagi tagihan (split bill) memisahkan item yang dibayar sekarang ke nota sendiri. Menghapus bill yang sudah dikirim ke dapur dicatat dan dipantau di Pengawasan kasir.

## Shift kasir dan kas laci
Menu Shift. Saat menutup shift, hitung uang tunai di laci dan isi jumlahnya; sistem baru menunjukkan lebih atau kurang setelah disimpan. Uang yang seharusnya ada = modal awal + penjualan tunai, dikurangi pengeluaran yang diambil dari laci dan retur tunai. Shift tidak bisa ditutup bila masih ada open bill.

## Diskon, promo, dan voucher
Di keranjang tekan Beri diskon. Promo (menu Promo, paket Usaha ke atas) dibuat pemilik: persen atau rupiah, minimal belanja, batas diskon, hari dan jam berlaku (happy hour), tanggal, outlet, dan kode voucher. Kasir mengetuk promo atau mengetik kode voucher. Diskon manual bisa persen atau rupiah. Kasir tanpa izin diskon wajib menulis alasan, dan boleh sampai batas di Pengaturan usaha (bawaan 10%). Di atas batas itu perlu PIN atasan. Pemilik dan admin bisa memberi diskon berapa pun tanpa PIN. Server selalu menghitung ulang diskon.

## PIN atasan
Fitur paket Usaha ke atas. PIN 4 sampai 6 angka diatur di menu Pengguna (ubah pengguna, kolom PIN atasan); tiap PIN harus unik. Dipakai agar kasir bisa membatalkan penjualan, meretur, atau memberi diskon besar dengan persetujuan atasan yang punya izin itu, langsung di layar. Salah PIN 5 kali berturut-turut mengunci 10 menit. Setiap persetujuan tercatat (siapa meminta, siapa menyetujui) di Pengawasan kasir. PIN butuh internet, jadi tidak bisa dipakai saat kasir offline.

## Membatalkan penjualan (void)
Menu Penjualan, pilih nota, lalu Batalkan penjualan dengan alasan. Stok bahan kembali dan penjualan tidak dihitung lagi di shift dan laporan. Perlu izin pembatalan atau PIN atasan. Penjualan yang sudah punya retur tidak bisa dibatalkan seluruhnya.

## Retur sebagian
Menu Penjualan, buka nota yang lunas, bagian Retur sebagian. Isi jumlah item yang dikembalikan, alasan, dan dikembalikan lewat tunai atau cara bayar asli. Centang "Kembalikan bahannya ke stok" bila makanan masih layak, hilangkan centang bila sudah terbuang. Diskon, service, dan pajak ikut dikembalikan sebanding; retur terakhir mengambil sisanya persis. Retur tunai butuh shift yang sedang buka karena uang keluar dari laci. Retur tercatat sebagai nomor RTR- dan otomatis mengurangi penjualan, laba, dan kas shift di laporan. Butuh izin pembatalan atau PIN atasan.

## Layar dapur
Menu Layar Dapur (paket Usaha ke atas), dipakai di tablet. Pesanan baru muncul sendiri dengan bunyi; ketuk layar sekali agar browser mengizinkan suara. Ketuk Siap bila pesanan jadi. Tambahan dari bill yang sama datang sebagai tiket baru berisi tambahannya saja. Tiket bisa dicetak atau dikirim lewat Bluetooth.

## Produk, kategori, satuan, dan foto menu
Menu Produk: menu, bahan, dan topping. Satuan di menu Satuan. Foto menu opsional di form produk (JPG, PNG, atau WebP); dikecilkan otomatis, dan tanpa foto kasir menampilkan ikon. Foto disimpan di folder server dan tidak ikut cadangan database, jadi salin folder foto juga. Impor dari Excel (CSV) di menu Produk, Impor; tersedia berkas contoh; ada kolom barcode (tidak boleh kembar, EAN-13 harus benar, sel kosong tidak menghapus barcode yang sudah ada); belum ada kolom foto. Label barcode: menu Produk, tombol Label barcode: pilih produk dan jumlah, tekan Buat barcode untuk yang belum punya, lalu Cetak label (lembar A4 tiga kolom atau label kecil 50 x 30 mm, harga di label opsional, maksimal 300 label sekali cetak).

## Resep dan HPP (paket Usaha ke atas)
Buat bahan (gula, susu, cup), lalu isi resep di tiap menu. Setiap penjualan mengurangi bahan sesuai resep dan menghitung HPP (harga pokok) per porsi dari harga beli terbaru. Margin menu = harga jual dikurangi HPP. Dasbor memberi peringatan bila margin turun atau di bawah batas di Pengaturan usaha.

## Stok, pembelian, dan supplier
Menu Stok menampilkan stok per outlet dan kartu stok per barang. Pembelian (paket Usaha ke atas): catat tiap belanja; satuan beli boleh beda dari satuan stok; harga beli terbaru menjadi HPP; pembelian yang salah bisa dibatalkan. Supplier dikelola di menu Supplier. Daftar belanja otomatis menandai bahan yang stoknya di bawah minimum atau diperkirakan habis kurang dari 3 hari, dengan jumlah beli untuk sekitar 7 hari dari pemakaian 14 hari terakhir, dikelompokkan per supplier.

## Hitung stok dan barang keluar
Hitung stok (paket Usaha ke atas): hitung barang di tempat tanpa melihat angka sistem; selisih muncul setelah disimpan dan masuk laba rugi. Lakukan rutin, misalnya tiap minggu. Barang keluar: catat barang rusak, basi, tumpah, atau dicicip supaya stok dan laba rugi tetap benar.

## Transfer stok antar outlet (paket Pro)
Kirim dari gudang ke outlet. Outlet penerima mengisi jumlah yang benar-benar datang lalu menekan Terima. Transfer bisa dibatalkan sebelum diterima.

## Pajak dan service charge (paket Usaha ke atas)
Persennya diatur per outlet di menu Outlet: nama dan persen pajak (misalnya PB1 10%), persen service, dan apakah harga sudah termasuk pajak; isi 0 bila tidak dipakai. Di kasir, kasir mencentang "Kenakan service" dan "Kenakan PB1" per nota (bawaan kosong), dan hanya yang dicentang yang dihitung. Bila PB1 wajib dipungut di daerah Anda, pastikan kasir mencentangnya; centang yang terlewat berarti pajak tidak terpungut. Di laporan, pajak tidak dihitung sebagai pendapatan karena disetor ke pemda; service dihitung sebagai pendapatan usaha.

## Pengeluaran operasional dan laba bersih (paket Usaha ke atas)
Menu Pengeluaran: catat sewa, gaji, listrik, gas, ongkir, perawatan, atau kategori buatan sendiri, dengan tanggal (tidak boleh di masa depan), nominal, dan catatan. Centang "Diambil dari laci kasir" bila uangnya keluar dari laci; kas yang seharusnya ada di shift yang sedang buka berkurang. Membeli bahan baku dicatat di Pembelian, bukan di sini, agar tidak terhitung dua kali. Pengeluaran yang dihapus tetap meninggalkan jejak. Laba rugi menampilkan laba kotor, laba sebelum biaya operasional, biaya per kategori, dan laba bersih.

## Laporan
Dasbor: penjualan hari ini dibanding kemarin pada jam yang sama, grafik harian, metode bayar. Laporan penjualan: per hari dan per metode bayar (cocokkan total QRIS dengan mutasi rekening). Menu terlaris: jumlah terjual, penjualan, dan margin. Laba rugi: penjualan bersih dikurangi HPP, barang keluar, selisih stok, lalu biaya operasional menjadi laba bersih. Semua laporan bisa difilter per outlet dan tanggal dan diunduh sebagai Excel (CSV). Paket Gratis hanya melihat laporan 30 hari terakhir. Ringkasan harian bisa dikirim ke WhatsApp pemilik.

## Pengawasan kasir
Menu Pengawasan kasir (paket Usaha ke atas) menampilkan per kasir: transaksi, pembatalan, diskon, bill yang dihapus, selisih kas, dan persetujuan atasan. Tanda muncul bila pembatalan di atas 3% transaksi, diskon di atas 10% transaksi, open bill dihapus setelah dikirim ke dapur, atau kas sering kurang. Tanda bukan bukti kecurangan; periksa nota dan rekaman bila perlu.

## Ringkasan harian ke WhatsApp
Pengaturan usaha, bagian Ringkasan harian ke WhatsApp: isi nomor WhatsApp pemilik dan token Fonnte. Dikirim otomatis tiap malam (bawaan jam 23.00) dan perlu penjadwal (cron) aktif di server. Pakai nomor pengirim khusus, bukan nomor pribadi, karena layanan tidak resmi bisa membuat nomor pengirim diblokir WhatsApp. Ada tombol kirim pesan tes.

## Pengguna, peran, dan izin
Menu Pengguna: pemilik atau admin membuat akun, mengikat kasir ke satu outlet, dan membuat kata sandi baru bila ada yang lupa. Peran bawaan: Pemilik (semua izin), Admin, Kasir, Dapur, Gudang. Mengatur peran dan izin sendiri (menu Peran & izin) adalah fitur paket Pro. Jumlah pengguna dibatasi paket; pengguna yang melebihi batas dijeda.

## Paket, lisensi, dan masa percobaan
Paket Gratis, Usaha, dan Pro dengan batas outlet dan pengguna berbeda (lihat tabel paket). Instalasi baru berjalan sebagai Pro selama 14 hari tanpa lisensi. Kode lisensi dimasukkan di menu Paket & lisensi. Setelah lisensi berakhir ada masa tenggang 7 hari, lalu sistem turun ke Gratis; data tidak hilang, fitur paket di atasnya terkunci.

## Cadangan data
Cadangan otomatis tiap malam jam 02.00 dan menyimpan 14 terakhir; butuh penjadwal (cron) aktif di server. Pemilik bisa mengunduhnya di menu Cadangan data. Memulihkan memakai perintah pos:restore di server. Foto menu tidak ikut cadangan database.

## Tanya AI (asisten laporan)
Menu Tanya AI untuk pengguna dengan izin Tanya AI (pemilik dan admin bawaan), fitur paket Pro. Pemilik menyalakannya di Pengaturan usaha bagian Asisten AI dengan kunci API Claude milik usaha dan persetujuan pengiriman data ringkasan. AI hanya membaca laporan, tidak mengubah data, dan alat yang tersedia mengikuti izin laporan penanya. Bisa membuat berkas PDF atau Excel (berlaku 24 jam). Ada batas pertanyaan per orang per hari.

## Perangkat: printer dan tablet
Menu Tes perangkat untuk mencoba printer dan layar. Struk Bluetooth butuh aplikasi RawBT yang tersambung ke printer. Struk terpotong atau terlipat berarti ukuran kertas di Pengaturan usaha (58 atau 80 mm) tidak sama dengan printer.

## Masalah umum
"Halaman kedaluwarsa" saat menyimpan: halaman terlalu lama terbuka, muat ulang lalu ulangi. Lupa kata sandi: minta pemilik atau admin membuat kata sandi baru di menu Pengguna. Stok minus: ada pembelian yang belum dicatat atau resepnya salah; catat pembelian lalu hitung stok. "Buka shift dulu": kasir harus membuka shift sebelum berjualan. Menu tidak tampil di kasir: periksa produknya aktif dan bertipe menu. Fitur terkunci: lihat paket di menu Paket & lisensi.

## QRIS dinamis
Cara bayar "QRIS Dinamis" muncul di kasir bila pemilik menyalakan dan mengisi tautan penyedia di Pengaturan usaha, bagian QRIS dinamis. Di dialog Bayar pilih QRIS Dinamis, tekan Buat kode QR, dan perlihatkan kode ke pelanggan. Layar menunggu sampai penyedia melaporkan pembayaran, lalu nota bisa diselesaikan. Penyedia yang dipakai (KiPay) mengenali pembayaran dengan mencocokkan nominal dan kode unik acak 1 sampai 999 rupiah, jadi pelanggan membayar nominal nota ditambah kode unik; nota tetap tercatat sebesar nominal nota. Sistem hanya mencatat lunas bila penyedia melaporkan pembayaran untuk kode itu, dan satu kode hanya bisa dipakai satu nota. Butuh internet; saat offline pakai cara bayar lain. Tautan disimpan terenkripsi dan tidak dikirim ke layar kasir. Penyedia ini tidak berizin Bank Indonesia dan tidak memakai KYC; risiko ditanggung pemilik usaha. Tabel kode QRIS terakhir ada di Pengaturan usaha; kode yang sudah lunas tetapi "Belum dipakai" berarti uang masuk tetapi nota belum dibuat. Retur nota QRIS dinamis harus dikembalikan pelanggan secara manual, bukan otomatis lewat QRIS.
