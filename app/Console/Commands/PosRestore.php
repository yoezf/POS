<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Replaces the whole database with a backup, after taking a fresh backup of what is there now. */
class PosRestore extends Command
{
    protected $signature = 'pos:restore {file? : Nama file cadangan (lihat storage/app/backups). Kosong = daftar cadangan}';

    protected $description = 'Pulihkan database dari cadangan (menimpa semua data sekarang)';

    public function handle(): int
    {
        if (config('tenancy.enabled') && !\App\Support\Tenancy::current()) {
            $this->error('Gunakan umkm:run restore --umkm=... untuk memulihkan database UMKM.');

            return self::FAILURE;
        }

        $name = $this->argument('file');
        if (!$name) {
            $this->table(['File', 'Ukuran KB'], array_map(fn ($b) => [$b['name'], number_format($b['size'] / 1024, 0, ',', '.')], Backup::list()));
            $this->line('Pulihkan: php artisan pos:restore <nama file>');
            return self::SUCCESS;
        }
        $path = Backup::path(basename($name));
        if (!$path) {
            $this->error("Cadangan $name tidak ditemukan di storage/app/backups.");
            return self::FAILURE;
        }
        $db = DB::getDatabaseName();
        $this->warn("Semua data di database \"$db\" akan diganti isi $name.");
        if ($this->ask("Ketik nama database ($db) untuk melanjutkan") !== $db) {
            $this->line('Dibatalkan, tidak ada yang berubah.');
            return self::FAILURE;
        }
        try {
            $before = Backup::create();
            $this->line('Data sekarang dicadangkan dulu: ' . basename($before));
            Backup::restore($path);
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        Cache::flush();
        $this->info("Database dipulihkan dari $name.");
        return self::SUCCESS;
    }
}
