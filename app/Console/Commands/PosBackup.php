<?php

namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

/** Runs every night at 02:00 through the scheduler (routes/console.php); can also be run by hand. */
class PosBackup extends Command
{
    protected $signature = 'pos:backup';

    protected $description = 'Cadangkan database ke storage/app/backups (dan ke BACKUP_DISK bila diisi)';

    public function handle(): int
    {
        if (config('tenancy.enabled') && !\App\Support\Tenancy::current()) {
            $this->error('Gunakan umkm:run backup untuk mencadangkan database UMKM.');

            return self::FAILURE;
        }

        try {
            $path = Backup::create();
        } catch (\Throwable $e) {
            $this->error('Cadangan gagal: ' . $e->getMessage());
            report($e);
            return self::FAILURE;
        }
        $this->info(sprintf('Cadangan dibuat: %s (%s KB). Disimpan %d cadangan terbaru.', basename($path), number_format(filesize($path) / 1024, 0, ',', '.'), config('pos.backup.keep')));
        return self::SUCCESS;
    }
}
