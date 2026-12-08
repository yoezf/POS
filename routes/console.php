<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs the server's cron: * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
if (config('tenancy.enabled')) {
    Schedule::useCache('file');
    Schedule::command('umkm:run ai-clean')->hourly()->withoutOverlapping();
    Schedule::command('umkm:run backup')->dailyAt('02:00')->withoutOverlapping();
    Schedule::command('umkm:run summary')->dailyAt(config('pos.summary_at'))->withoutOverlapping();
} else {
    Schedule::command('ai:bersihkan')->hourly();
    Schedule::command('pos:backup')->dailyAt('02:00')->withoutOverlapping();
    Schedule::command('pos:summary')->dailyAt(config('pos.summary_at'))->withoutOverlapping();
}
