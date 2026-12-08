<?php

namespace App\Console\Commands;

use App\Models\Outlet;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Installs into the empty database named in .env: tables, roles, the first outlet and the owner.
 * Refuses a database that already has users, so it can never overwrite a running business.
 */
class PosInstall extends Command
{
    protected $signature = 'pos:install
        {--username=pemilik : Username of the owner account}
        {--password= : Owner password (min. 8 characters); generated when left out}';

    protected $description = 'Pasang Hormone Growth ke database kosong (tabel, peran, outlet pertama, akun pemilik)';

    public function handle(): int
    {
        if (config('tenancy.enabled')) {
            $this->error('Gunakan platform:install dan buat UMKM melalui dashboard admin pusat.');

            return self::FAILURE;
        }

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $this->error('Database tidak bisa dihubungi. Periksa DB_HOST, DB_DATABASE, DB_USERNAME, DB_PASSWORD di .env.');
            $this->line($e->getMessage());
            return self::FAILURE;
        }
        if (Schema::hasTable('users') && DB::table('users')->exists()) {
            $this->error('Database "' . DB::getDatabaseName() . '" sudah berisi pengguna. Instalasi dibatalkan supaya tidak menimpa apa pun.');
            $this->line('Untuk memperbarui sistem yang sudah jalan, pakai: php artisan migrate --force');
            return self::FAILURE;
        }

        $username = Str::lower(trim((string) $this->option('username')));
        if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
            $this->error('Username minimal 3 karakter: huruf kecil, angka, titik, garis bawah, atau minus.');
            return self::FAILURE;
        }
        $password = (string) ($this->option('password') ?: Str::password(12, true, true, false));
        if (strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');
            return self::FAILURE;
        }

        $this->info('1/3 Membuat tabel...');
        Artisan::call('migrate', ['--force' => true]);

        $this->info('2/3 Menyiapkan peran dan izin...');
        (new RolesSeeder())->run();

        $this->info('3/3 Membuat outlet pertama dan akun pemilik...');
        DB::transaction(function () use ($username, $password) {
            $outlet = Outlet::firstOrCreate(['name' => 'Outlet Utama']);
            $owner = User::create(['name' => 'Pemilik', 'username' => $username, 'password' => $password, 'is_active' => true, 'outlet_id' => null]);
            $owner->assignRole('Pemilik');
            \App\Models\Setting::put(['installed_at' => now()->toDateString()]); // the 14-day Pro trial starts today
        });
        if (!file_exists(public_path('storage'))) {
            Artisan::call('storage:link');
        }

        $this->newLine();
        $this->info('Selesai. Buka ' . rtrim((string) config('app.url'), '/') . '/login');
        $this->line('  Nama pengguna : ' . $username);
        $this->line('  Kata sandi    : ' . $password . ($this->option('password') ? '' : '  (simpan sekarang, tidak ditampilkan lagi)'));
        $this->line('Saat pertama masuk, Panduan Awal meminta nama usaha, outlet, metode bayar, dan struk.');
        return self::SUCCESS;
    }
}
