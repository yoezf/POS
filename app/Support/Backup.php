<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Database backups as gzip files in storage/app/backups (backup-YYYYmmdd-His.sql.gz), the newest
 * config('pos.backup.keep') kept, and a second copy on config('pos.backup.disk') when one is set.
 */
class Backup
{
    public const NAME = '/^backup-\d{8}-\d{6}\.(sql|sqlite)\.gz$/';

    public static function dir(): string
    {
        // One folder per database, so a demo database and the real one never mix on the same machine.
        $dir = (config('pos.backup.path') ?: storage_path('app/backups')) . '/' . preg_replace('/[^A-Za-z0-9_.-]/', '_', basename(DB::getDatabaseName()));
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        return $dir;
    }

    /** @return array<int, array{name: string, size: int, at: int}> newest first */
    public static function list(): array
    {
        $files = [];
        foreach (glob(self::dir() . '/backup-*.gz') ?: [] as $f) {
            if (preg_match(self::NAME, basename($f))) {
                $files[] = ['name' => basename($f), 'size' => filesize($f), 'at' => filemtime($f)];
            }
        }
        usort($files, fn ($a, $b) => strcmp($b['name'], $a['name']));
        return $files;
    }

    /** Full path of a backup by its file name, or null when the name is not one of ours. */
    public static function path(string $name): ?string
    {
        return preg_match(self::NAME, $name) && is_file($p = self::dir() . '/' . $name) ? $p : null;
    }

    public static function create(): string
    {
        $driver = DB::getDriverName();
        $stamp = now()->format('Ymd-His');
        $target = self::dir() . "/backup-$stamp." . ($driver === 'sqlite' ? 'sqlite' : 'sql') . '.gz';
        $raw = tempnam(sys_get_temp_dir(), 'posbk');

        try {
            if ($driver === 'mysql') {
                self::withDefaultsFile(function (string $defaults) use ($raw) {
                    $p = new Process([config('pos.backup.mysqldump'), '--defaults-extra-file=' . $defaults, '--single-transaction', '--quick',
                        '--no-tablespaces', '--default-character-set=utf8mb4', '--result-file=' . $raw, DB::getDatabaseName()], null, self::env());
                    $p->setTimeout(600)->run();
                    if (!$p->isSuccessful()) {
                        throw new RuntimeException('mysqldump gagal: ' . trim($p->getErrorOutput() ?: $p->getOutput()));
                    }
                });
            } elseif ($driver === 'sqlite' && is_file($file = DB::connection()->getDatabaseName())) {
                DB::statement('VACUUM INTO ?', [$raw]);
            } else {
                throw new RuntimeException("Cadangan belum bisa dibuat untuk database jenis $driver.");
            }
            self::gzip($raw, $target);
        } finally {
            @unlink($raw);
        }

        self::prune();
        if ($disk = config('pos.backup.disk')) {
            $stream = fopen($target, 'r');
            $scope = Plan::host() ?: 'pos';
            if (TenantAddress::usesIp() && ($tenant = Tenancy::current())) {
                $scope .= '/'.$tenant->slug;
            }
            Storage::disk($disk)->put('backups/' . $scope . '/' . basename($target), $stream);
            is_resource($stream) && fclose($stream);
        }
        return $target;
    }

    /** Puts a backup back into this database (mysql only). The caller makes a fresh backup first. */
    public static function restore(string $path): void
    {
        if (DB::getDriverName() !== 'mysql') {
            throw new RuntimeException('Pemulihan otomatis hanya untuk MySQL.');
        }
        $sql = tempnam(sys_get_temp_dir(), 'posrs');
        try {
            $in = gzopen($path, 'rb');
            $out = fopen($sql, 'wb');
            while (!gzeof($in)) {
                fwrite($out, gzread($in, 1 << 20));
            }
            gzclose($in);
            fclose($out);
            self::withDefaultsFile(function (string $defaults) use ($sql) {
                $p = new Process([config('pos.backup.mysql'), '--defaults-extra-file=' . $defaults, '--default-character-set=utf8mb4', DB::getDatabaseName()], null, self::env());
                $p->setInput(fopen($sql, 'rb'))->setTimeout(1200)->run();
                if (!$p->isSuccessful()) {
                    throw new RuntimeException('Pemulihan gagal: ' . trim($p->getErrorOutput()));
                }
            });
        } finally {
            @unlink($sql);
        }
    }

    public static function prune(?int $keep = null): void
    {
        foreach (array_slice(self::list(), $keep ?? (int) config('pos.backup.keep')) as $old) {
            @unlink(self::dir() . '/' . $old['name']);
        }
    }

    /** Windows: a web server may start PHP without SystemRoot, and the MySQL tools cannot open a socket without it. */
    private static function env(): ?array
    {
        return PHP_OS_FAMILY === 'Windows' ? ['SystemRoot' => getenv('SystemRoot') ?: 'C:\Windows'] : null;
    }

    /** The password goes in a private temp file, never on the command line where other users could see it. */
    private static function withDefaultsFile(callable $run): void
    {
        $c = DB::connection()->getConfig();
        $file = tempnam(sys_get_temp_dir(), 'posmy');
        @chmod($file, 0600);
        $q = fn ($v) => '"' . addcslashes((string) $v, "\\\"") . '"';
        file_put_contents($file, "[client]\nuser={$q($c['username'] ?? '')}\npassword={$q($c['password'] ?? '')}\nhost={$q($c['host'] ?? '127.0.0.1')}\nport=" . (int) ($c['port'] ?? 3306) . "\n");
        try {
            $run($file);
        } finally {
            @unlink($file);
        }
    }

    private static function gzip(string $from, string $to): void
    {
        $in = fopen($from, 'rb');
        $out = gzopen($to, 'wb6');
        while (!feof($in)) {
            gzwrite($out, fread($in, 1 << 20));
        }
        fclose($in);
        gzclose($out);
    }
}
