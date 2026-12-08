<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Throwable;

class TenantTask extends Command
{
    protected $signature = 'umkm:run {task : migrate, backup, restore, ai-clean, atau summary} {--umkm= : Slug UMKM} {--file= : Nama file untuk pemulihan}';

    protected $description = 'Jalankan tugas di database UMKM yang dipilih';

    public function handle(): int
    {
        $task = $this->argument('task');
        $command = match ($task) {
            'migrate' => 'migrate',
            'backup' => 'pos:backup',
            'restore' => 'pos:restore',
            'ai-clean' => 'ai:bersihkan',
            'summary' => 'pos:summary',
            default => null,
        };
        $slug = $this->option('umkm');
        $file = $this->option('file');
        if (!config('tenancy.enabled') || !$command || ($task === 'restore' && (!$slug || ($file && $this->input->isInteractive() === false)))) {
            $this->error('Aktifkan mode multi-tenant dan pilih tugas yang valid. Pemulihan membutuhkan --umkm dan konfirmasi interaktif.');

            return self::FAILURE;
        }

        $params = match ($task) {
            'migrate' => ['--force' => true, '--database' => Tenancy::CONNECTION],
            'restore' => ['file' => $file],
            default => [],
        };

        $query = Tenant::whereIn('status', in_array($task, ['summary', 'ai-clean'], true) ? ['active'] : ['active', 'suspended']);
        $query->when($slug, fn ($q) => $q->where('slug', $slug));
        $found = false;
        $failed = false;

        foreach ($query->lazyById() as $tenant) {
            $found = true;
            if ($task === 'restore' && $file && $tenant->status !== 'suspended') {
                $this->error('Jeda akses UMKM melalui admin pusat sebelum memulai pemulihan.');

                return self::FAILURE;
            }

            try {
                $this->info($tenant->slug);
                $failed = Tenancy::run($tenant, fn () => Artisan::call($command, $params, $this->output)) !== self::SUCCESS || $failed;
            } catch (Throwable $error) {
                report($error);
                $this->error('Tugas gagal untuk '.$tenant->slug.'. Periksa log server.');
                $failed = true;
            }
        }

        if ($slug && !$found) {
            $this->error('UMKM tidak ditemukan atau belum siap.');

            return self::FAILURE;
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
