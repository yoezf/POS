# Hormone Growth untuk banyak UMKM

Mode multi-tenant memakai satu kode aplikasi, satu database pusat, dan satu database per UMKM. Setiap UMKM punya subdomain, akun pemilik, file unggahan, cache, dan sesi sendiri. Akun admin pusat dikelola terpisah dari akun POS. Mode lama tetap aktif ketika `TENANCY_ENABLED=false`.

## Menyiapkan server baru

1. Pasang satu salinan proyek. Arahkan domain admin dan wildcard subdomain usaha ke direktori `public` salinan tersebut. Contohnya `admin.pos.contoh.id` dan `*.pos.contoh.id`. Pasang sertifikat HTTPS yang mencakup keduanya. Untuk instalasi multi-tenant, file usaha dilayani melalui `/media-umkm`. Gunakan direktori aplikasi baru agar symlink `public/storage` dari instalasi sebelumnya tidak ikut terbawa.
2. Buat database pusat yang kosong, terpisah dari database POS lama. Untuk MariaDB gunakan `DB_CONNECTION=mysql`. Pengguna database aplikasi memerlukan hak migrasi pada database pusat dan hak membuat serta memigrasikan database dengan awalan literal `pos_`. Batasi haknya ke namespace itu dan database pusat. Pilih nama database pusat di luar namespace UMKM, seperti `hg_platform`. Untuk uji lokal, buat file SQLite kosong untuk database pusat, lalu gunakan `DB_CONNECTION=sqlite`. File database UMKM SQLite berada di `storage/app/tenant-databases` secara default.
3. Isi `.env` dengan konfigurasi berikut dan kredensial database pusat. Gunakan satu `APP_KEY` yang stabil. Untuk koneksi MySQL/MariaDB gunakan variabel `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` dan `DB_PASSWORD`, dan biarkan `DB_URL` kosong.

   ```dotenv
   APP_URL=https://admin.pos.contoh.id
   TENANCY_ENABLED=true
   TENANCY_DOMAIN=pos.contoh.id
   TENANCY_ORIGIN=https://admin.pos.contoh.id
   APP_DEBUG=false
   ```

4. Jalankan perintah berikut sebagai pengguna yang juga menjalankan PHP agar direktori penyimpanan bisa ditulis. Gunakan PHP-FPM atau model proses Laravel standar. Mode ini belum diuji pada Octane.

   ```sh
   php artisan optimize:clear
   php artisan platform:install pengelola
   php artisan optimize
   ```

   `platform:install` meminta kata sandi admin pusat secara interaktif. Berikan nama pengguna baru jika akan membuat admin pusat tambahan. Gunakan `platform:install` tanpa argumen untuk memperbarui skema pusat.

## Mengelola usaha

Masuk melalui `https://admin.pos.contoh.id/pusat/masuk`. Di **Tambah UMKM**, isi nama usaha, subdomain, paket, dan akun awal pemilik. Paket Usaha dan Pro memerlukan tanggal akhir. Pro juga membutuhkan batas outlet. Bagikan tautan masuk dan kata sandi awal hanya kepada pemilik. Pemilik mengubah kata sandi di profil.

Gunakan **Kelola** untuk memperpanjang paket, mengubah batas outlet, atau menjeda akses. Pada akhir masa berlaku, UMKM beralih ke Gratis. Data tetap tersimpan. Jika penyiapan database gagal, detail kesalahan tercatat di log Laravel. Buka UMKM berstatus **Belum siap** untuk mencoba lagi.

## Uji sementara lewat IP

Mode IP memakai satu port admin dan satu port untuk setiap UMKM. Tentukan rentang port yang tersedia satu kali pada instalasi uji multi-tenant. Setelah itu dashboard bisa memilih port untuk setiap UMKM baru.

```dotenv
APP_URL=http://127.0.0.1:18831
TENANCY_ENABLED=true
TENANCY_ORIGIN=http://127.0.0.1:18831
TENANCY_IP_PREVIEW=true
TENANCY_IP_PORT_RANGE=18841-18842
```

Siapkan database dan akun admin seperti di atas. Untuk uji lokal, jalankan perintah berikut di tiga terminal yang berbeda dari folder proyek.

```sh
php artisan serve --host=127.0.0.1 --port=18831
php artisan serve --host=127.0.0.1 --port=18841
php artisan serve --host=127.0.0.1 --port=18842
```

Buka `http://127.0.0.1:18831/pusat/masuk`, lalu pilih **Tambah UMKM**. Pada **Port akses IP**, biarkan **Otomatis** atau pilih port yang kosong. Dashboard menyimpan port bersama data UMKM dan menampilkan tautan masuk. Tiap port harus sudah dilayani oleh server dengan kode aplikasi yang sama.

Instalasi lama dapat mempertahankan `TENANCY_IP_TENANTS` agar tautan UMKM yang sudah ada tetap aktif. Gunakan rentang baru yang berbeda dari port admin dan port dalam pemetaan lama, lalu jalankan `php artisan platform:install` dan `php artisan optimize`. Kode UMKM tetap sama saat beralih ke subdomain.

Jika uji dilakukan dari luar VPS, gunakan Apache atau Nginx dengan HTTPS pada setiap port yang dipilih. Gunakan sertifikat yang valid untuk IP tersebut, arahkan tiap port ke direktori `public` instalasi uji, dan pertahankan IP serta port pada header `Host`. Ganti `APP_URL` dan `TENANCY_ORIGIN` ke alamat HTTPS admin. HTTP hanya didukung untuk loopback `127.*`. Opsi **Ingat saya** dimatikan selama mode IP karena browser mengirim cookie ke alamat IP yang sama pada semua port.

## Pembaruan dan cadangan

Saat memperbarui kode, jalankan migrasi pusat dan setiap UMKM.

```sh
php artisan platform:install
php artisan umkm:run migrate
php artisan optimize
```

Jalankan `php artisan schedule:run` setiap menit di cron. Mode multi-tenant menjalankan pembersihan, cadangan, dan ringkasan pada database UMKM masing-masing. Untuk mencadangkan satu UMKM secara manual, gunakan `php artisan umkm:run backup --umkm=kedai-baru`.

Untuk pemulihan MySQL/MariaDB, jeda UMKM yang dipilih dan biarkan permintaan aktif selesai, lalu jalankan `php artisan umkm:run restore --umkm=kedai-baru --file=<nama-file>` secara interaktif. Uji dahulu dengan database uji. Cadangkan database pusat dan direktori file usaha secara terpisah. Cadangan POS harian berisi database UMKM.

Rilis ini menyiapkan UMKM baru. Pemindahan data dari instalasi POS lama membutuhkan proses impor terpisah. Verifikasi isolasi, pemulihan file dan database, serta kapasitas transaksi pada lingkungan uji sebelum menerima pelanggan produksi.
