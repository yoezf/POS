<?php

namespace App\Console\Commands;

use App\Models\AiFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class AiClean extends Command
{
    protected $signature = 'ai:bersihkan';

    protected $description = 'Hapus laporan PDF/Excel buatan asisten AI yang sudah kedaluwarsa';

    public function handle(): int
    {
        $old = AiFile::where('expires_at', '<', now())->get();
        foreach ($old as $file) {
            Storage::disk('local')->delete($file->path);
            $file->delete();
        }
        $this->info($old->count() . ' berkas dihapus.');
        return self::SUCCESS;
    }
}
