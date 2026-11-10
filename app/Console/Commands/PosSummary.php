<?php

namespace App\Console\Commands;

use App\Models\Outlet;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\InsightService;
use App\Support\Plan;
use App\Support\WhatsApp;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/** Sends each outlet's day to the owner's WhatsApp; scheduled at config('pos.summary_at'). */
class PosSummary extends Command
{
    protected $signature = 'pos:summary {--tanggal= : YYYY-MM-DD, default hari ini} {--lihat : Tampilkan saja, tidak dikirim}';

    protected $description = 'Kirim ringkasan harian tiap outlet ke WhatsApp owner';

    public function handle(InsightService $insights): int
    {
        $day = $this->option('tanggal') ? Carbon::createFromFormat('!Y-m-d', $this->option('tanggal')) : today();
        $outlets = Outlet::whereIn('id', Plan::allowedOutletIds())->orderBy('name')->get()
            ->filter(fn ($o) => Sale::where('outlet_id', $o->id)->whereIn('status', ['paid', 'void'])->whereDate('created_at', $day)->exists());
        $texts = $outlets->map(fn ($o) => $insights->dailySummary($o, $day));
        foreach ($texts as $t) {
            $this->line($t . "\n");
        }
        if ($this->option('lihat')) {
            return self::SUCCESS;
        }
        if (!Plan::has('alerts') || !WhatsApp::ready() || $texts->isEmpty()) {
            $this->line('Tidak dikirim: ' . ($texts->isEmpty() ? 'tidak ada penjualan.' : 'paket tanpa ringkasan, atau nomor/token WhatsApp belum diisi.'));
            return self::SUCCESS;
        }
        $error = WhatsApp::send(WhatsApp::recipients(), $texts->implode("\n\n"));
        Setting::put(['summary_last' => json_encode(['at' => now()->format('d/m/Y H:i'), 'ok' => $error === null, 'message' => $error])]);
        $error ? $this->error($error) : $this->info('Terkirim ke ' . implode(', ', WhatsApp::recipients()));
        return $error ? self::FAILURE : self::SUCCESS;
    }
}
