<?php

namespace App\Http\Controllers;

use App\Support\Backup;

/** Cadangan data: the owner sees the nightly backups, makes one now, and downloads any of them. */
class BackupController extends Controller
{
    public function index()
    {
        return view('settings.backups', ['backups' => Backup::list(), 'offsite' => (bool) config('pos.backup.disk')]);
    }

    public function store()
    {
        try {
            $path = Backup::create();
        } catch (\Throwable $e) {
            report($e);
            return back()->withErrors(['backup' => 'Cadangan gagal dibuat: ' . $e->getMessage()]);
        }
        return back()->with('ok', 'Cadangan ' . basename($path) . ' dibuat.');
    }

    public function download(string $name)
    {
        $path = Backup::path($name);
        abort_unless($path, 404);
        return response()->download($path, $name, ['Content-Type' => 'application/gzip']);
    }
}
