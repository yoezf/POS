<?php

namespace App\Console\Commands;

use App\Models\PlatformAdmin;
use App\Support\TenantAddress;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use LogicException;

class PlatformInstall extends Command
{
    protected $signature = 'platform:install {username? : Nama pengguna admin pusat baru}';

    protected $description = 'Siapkan database pusat dan, jika diminta, buat akun admin pusat';

    public function handle(): int
    {
        if (!config('tenancy.enabled')) {
            $this->error('Aktifkan TENANCY_ENABLED pada instalasi pusat terlebih dahulu.');

            return self::FAILURE;
        }

        if (TenantAddress::usesIp()) {
            try {
                TenantAddress::ipPorts();
                TenantAddress::ipRange();
            } catch (LogicException $error) {
                $this->error($error->getMessage());

                return self::FAILURE;
            }
        }

        $result = $this->call('migrate', ['--path' => 'database/central', '--force' => true]);
        if ($result !== self::SUCCESS) {
            return $result;
        }
        File::ensureDirectoryExists(storage_path('framework/platform-sessions'), 0750);

        if (!$username = $this->argument('username')) {
            return self::SUCCESS;
        }
        $password = $this->secret('Kata sandi admin pusat (minimal 12 karakter)');
        $confirmation = $this->secret('Ulangi kata sandi');
        $validator = Validator::make(compact('username', 'password') + ['password_confirmation' => $confirmation], [
            'username' => ['required', 'regex:/^[a-z0-9._-]{3,50}$/D', 'unique:platform_admins,username'],
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed'],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        PlatformAdmin::create(compact('username', 'password'));
        $this->info('Admin pusat siap masuk di '.rtrim(config('tenancy.origin'), '/').'/pusat/masuk');

        return self::SUCCESS;
    }
}
