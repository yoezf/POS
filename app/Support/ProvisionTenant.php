<?php

namespace App\Support;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ProvisionTenant
{
    public function create(Tenant $tenant, string $username, string $password): void
    {
        Cache::store('file')->lock('provision-umkm:'.$tenant->id, 600)->block(3, function () use ($tenant, $username, $password) {
            if ($tenant->fresh()->status !== 'pending') {
                throw new RuntimeException('UMKM sudah disiapkan.');
            }

            $connection = Tenancy::connection($tenant);

            if ($connection['driver'] === 'sqlite') {
                File::ensureDirectoryExists(dirname($connection['database']), 0750);
                fclose(fopen($connection['database'], 'ab'));
            } else {
                DB::statement("CREATE DATABASE IF NOT EXISTS `{$tenant->database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }

            Tenancy::run($tenant, function () use ($tenant, $username, $password) {
                if (Artisan::call('migrate', ['--database' => Tenancy::CONNECTION, '--force' => true]) !== 0) {
                    throw new RuntimeException('Migrasi database UMKM gagal.');
                }

                (new RolesSeeder)->run();

                DB::transaction(function () use ($tenant, $username, $password) {
                    Outlet::firstOrCreate(['name' => 'Outlet Utama']);
                    $owner = User::role('Pemilik')->first() ?? new User;
                    $owner->fill(['name' => 'Pemilik', 'username' => $username, 'password' => $password, 'is_active' => true]);
                    $owner->save();
                    $owner->assignRole('Pemilik');
                    Setting::put(['business_name' => $tenant->name, 'installed_at' => now()->toDateString()]);
                });
            });

            $tenant->update(['status' => 'active']);
        });
    }
}
