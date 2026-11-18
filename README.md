# Hormone Growth

Kasir dan back-office untuk usaha makanan & minuman. Ditulis dari nol (Laravel 12, PHP 8.2+, MySQL 8, Blade + Tailwind + Alpine), tanpa kode pihak ketiga selain library open source berlisensi MIT.

## Status

| Fase | Isi | Status |
|---|---|---|
| 1. Fondasi | login dengan nama pengguna, outlet, pengguna, peran & izin, pengaturan usaha, Panduan Awal, instalasi | selesai |
| 2. Produk & stok | kategori, produk, satuan, topping, resep, stok per outlet, kartu stok | selesai |
| 3. Kasir | keranjang, topping, catatan, diskon, multi-bayar, split bill, open bill, shift + selisih, struk cetak/Bluetooth/WhatsApp, offline | selesai |
| 4. Dapur | Layar Dapur (otomatis, bunyi, siap/kembalikan), tiket dapur cetak/Bluetooth, open bill langsung ke dapur, tambahan saja yang dikirim | selesai |
| 5. Operasional stok | supplier, pembelian (satuan bebas, HPP otomatis, batal), transfer antar-outlet (kirim, terima dengan selisih, batal), hitung stok buta, barang keluar dengan alasan dan nilai | selesai |
| 6. Laporan | dasbor hari ini, laporan penjualan (per hari, per metode bayar), menu terlaris dengan margin, laba rugi sederhana, unduh CSV untuk Excel; riwayat shift ada di menu Shift | selesai |
| 7. Rilis | impor produk dari Excel (CSV, diperiksa semua sebelum disimpan), halaman Tes perangkat (printer, Bluetooth, bunyi), Panduan di dalam aplikasi sesuai peran, uji instalasi bersih | selesai di kode; uji di HP/printer/tablet sungguhan oleh pemilik |

## Paket, lisensi, cadangan

- Instalasi baru berjalan **Pro 14 hari** (masa coba), lalu turun ke **Gratis** kalau belum ada lisensi. Isi paket: `config/pos.php` (`plans`, `features`).
- Lisensi dibuat di laptop penjual dengan alat `Desktop\pos-lisensi` (kunci rahasia tidak pernah ikut ke server), lalu ditempel pemilik usaha di menu **Paket & lisensi**. Lisensi terikat ke domain di `APP_URL`.
- Lisensi habis: masa tenggang 7 hari, lalu Gratis. Kasir tetap jalan, data tidak dihapus; outlet/pengguna di atas batas paket (yang terbaru) dijeda.
- Cadangan otomatis tiap malam 02.00 (`php artisan pos:backup`) ke `storage/app/backups/<database>`, 14 terakhir disimpan; butuh cron `* * * * * cd /path/app && php artisan schedule:run`. Pemilik bisa mengunduh di menu **Cadangan data**. Pulihkan: `php artisan pos:restore <file>`.
- Salinan di luar server: isi `BACKUP_DISK=s3` + kredensial R2/B2 di `.env`, lalu `composer require league/flysystem-aws-s3-v3`.
- Foto menu (opsional, dikecilkan otomatis) disimpan di `storage/app/public/products` (butuh `php artisan storage:link`). Foto TIDAK ikut cadangan database: salin folder itu juga. Tanpa foto, kasir menampilkan ikon.
- PIN atasan (paket Usaha ke atas): pembatalan, retur, dan diskon di atas batas (Pengaturan, default 10%) butuh PIN orang yang berizin; semua persetujuan tampil di Pengawasan kasir. PIN diatur di menu Pengguna. Demo: PIN pemilik 1234.
- Service dan PB1 dicentang kasir per nota (bawaan kosong); persennya dari pengaturan Outlet. Layar lama yang tidak mengirim centang tetap memakai cara lama (service kecuali bungkus, pajak selalu).
- Scan barcode produk di kasir (tombol ikon QR): kamera HP atau tablet (Chrome memakai BarcodeDetector bawaan, perangkat lain memakai ZXing yang dimuat sesuai kebutuhan), plus scanner fisik lewat kolom cari. Kolom Barcode di form Produk; `Buat barcode` membuat EAN-13 toko sendiri. Kamera butuh HTTPS atau localhost. Impor CSV punya kolom `barcode`; menu Produk > Label barcode mencetak label (SVG lewat picqer/php-barcode-generator: EAN-13 atau Code 128), A4 3 kolom atau 50x30 mm.
- Promo & voucher (menu Promo), pengeluaran operasional dan laba bersih (menu Pengeluaran, termasuk kas dari laci), retur sebagian (menu Penjualan > detail). Retur disimpan sebagai penjualan bernilai minus yang menunjuk ke aslinya, jadi laporan, kas shift, dan stok otomatis ikut.
- Tanya AI (paket Pro, izin `ai.ask`): chat laporan untuk pemilik dan admin lewat Claude. Nyalakan di Pengaturan usaha > Asisten AI dengan kunci API milik usaha (disimpan terenkripsi) dan persetujuan data. AI hanya membaca lewat alat yang membungkus laporan yang ada dan mengikuti izin penanya; bisa membuat PDF/Excel (berlaku 24 jam, dihapus `php artisan ai:bersihkan`, terjadwal tiap jam) dan menjawab soal sistem dari `resources/ai/pengetahuan.md` (perbarui bila fitur berubah; ada tes yang menjaganya cocok dengan config). Vendor lain bisa ditambah lewat antarmuka `AppServicesAiAiProvider`.
- QRIS dinamis (Pengaturan usaha > QRIS dinamis): tempel tautan KiPay (`https://api.kipay.biz.id/pay/qpg_...`, disimpan terenkripsi), centang pernyataan risiko, nyalakan. Cara bayar "QRIS Dinamis" muncul di kasir: buat kode QR, pelanggan membayar nominal + kode unik, kasir polling tiap 3 detik, nota hanya bisa selesai bila penyedia melaporkan lunas untuk kode itu (satu kode satu nota). Tanpa webhook; mode sandbox punya tombol simulasi. PERHATIAN: KiPay bekerja lewat pencocokan nominal dan tidak berizin BI/tanpa KYC; risiko ditanggung pemilik usaha. Adaptor lain bisa menggantikan `AppServicesQrisService`.
- Nama produk: `POS_PRODUCT_NAME` di `.env`. WhatsApp penjual di halaman paket: `POS_VENDOR_WHATSAPP`.

## Pengawasan untuk owner (paket Usaha)

- **Peringatan margin**: menu dengan margin di bawah batas atau turun dibanding rata-rata 30 hari; muncul setelah mencatat pembelian, di Dasbor, dan di ringkasan. Batas diatur di Pengaturan usaha.
- **Pengawasan kasir**: pembatalan, diskon, open bill yang dihapus (tercatat, termasuk yang sudah dikirim ke dapur) dan selisih kas per kasir.
- **Ringkasan harian**: dikirim tiap hari jam `POS_SUMMARY_AT` (default 23:00) ke WhatsApp owner lewat Fonnte (token + nomor di Pengaturan usaha); tetap bisa dibaca dan disalin di menu Ringkasan harian. Cek tanpa mengirim: `php artisan pos:summary --lihat`.
- **Daftar belanja**: bahan yang hampir habis, jumlah untuk 7 hari, per supplier terakhir, dengan tombol kirim ke WhatsApp supplier.

## Demo untuk calon pengguna

Data resto contoh (Dapur Nusantara: 2 outlet, 5 akun, 30 hari penjualan, pajak PB1 + service) di database terpisah:

1. Buat database kosong `db_pos_demo`.
2. `set DB_DATABASE=db_pos_demo` lalu `php artisan pos:demo` (sekitar 2,5 menit). Lakukan pagi sebelum acara supaya "hari ini" berisi.
3. Jalankan `demo-server.cmd` (hanya laptop ini) atau `demo-server.cmd 0.0.0.0` (HP di WiFi yang sama membuka `http://IP-laptop:8041`).
4. Di antara sesi: `php artisan pos:demo --reset` (beberapa detik).
5. Membangun pagi atau malam hari dan ingin "hari ini" terlihat ramai: `php artisan pos:demo --jam=15:30`.

Perintah ini menolak database yang berisi usaha sungguhan.

## Pasang di server

1. Buat database MySQL kosong dan user-nya.
2. `cp .env.example .env`, lalu isi `APP_URL`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
3. `bash install.sh --username=pemilik` (kata sandi pemilik dicetak sekali di akhir, atau beri `--password=...`).
4. Arahkan web server ke folder `public/`. Saat pertama masuk, Panduan Awal meminta nama usaha, outlet, metode bayar, dan struk.

Update: `bash deploy.sh`. Aset tampilan (`public/build`) ikut di repo, jadi server tidak butuh Node.

## Pengembangan

```bash
php artisan migrate:fresh --seed
php artisan pos:install --username=pemilik --password=rahasia123
npm run dev
php -d extension=pdo_sqlite -d extension=sqlite3 vendor/bin/phpunit
```

Izin dan peran bawaan ada di `config/pos.php`. Peran **Pemilik** selalu punya semua izin.
