<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Spatie\Permission\PermissionRegistrar;

class Tenancy
{
    public const CONNECTION = 'tenant';

    public static function current(): ?Tenant
    {
        return config('tenancy.current');
    }

    public static function mediaUrl(string $path): string
    {
        return (self::current() ? '/media-umkm/' : '/storage/').$path;
    }

    public static function connection(Tenant $tenant): array
    {
        if (!preg_match('/^pos_[a-f0-9]{32}$/D', $tenant->database)) {
            throw new LogicException('Nama database UMKM tidak valid.');
        }

        $centralName = config('tenancy.central_connection') ?? DB::getDefaultConnection();
        $central = config('database.connections.'.$centralName);
        if (!empty($central['url'])) {
            throw new LogicException('Mode multi-tenant membutuhkan konfigurasi database terpisah, tanpa DB_URL.');
        }

        return match ($central['driver']) {
            'sqlite' => array_replace($central, [
                'url' => null,
                'database' => rtrim(config('tenancy.sqlite_path'), '/\\').'/'.$tenant->database.'.sqlite',
                'busy_timeout' => 5000,
            ]),
            'mysql' => array_replace($central, ['database' => $tenant->database, 'url' => null]),
            default => throw new LogicException('Multi-tenant mendukung koneksi sqlite dan mysql (termasuk MariaDB melalui driver mysql).'),
        };
    }

    public static function run(Tenant $tenant, callable $callback): mixed
    {
        if (self::current()) {
            throw new LogicException('Konteks UMKM berlapis tidak didukung.');
        }

        $root = storage_path('app/umkm/'.$tenant->database);
        $url = $tenant->url() ?? config('tenancy.origin');
        $settings = [
            'tenancy.current' => $tenant,
            'tenancy.central_connection' => DB::getDefaultConnection(),
            'database.default' => self::CONNECTION,
            'database.connections.'.self::CONNECTION => self::connection($tenant),
            'app.url' => $url,
            'cache.default' => 'database',
            'cache.stores.database.connection' => self::CONNECTION,
            'cache.stores.database.lock_connection' => self::CONNECTION,
            'cache.stores.database.table' => 'cache',
            'cache.stores.database.lock_table' => 'cache_locks',
            'cache.limiter' => 'database',
            'session.driver' => 'database',
            'session.connection' => self::CONNECTION,
            'session.table' => 'sessions',
            'session.cookie' => self::cookieName('pos_umkm_'.$tenant->id, $url),
            'session.domain' => null,
            'session.path' => '/',
            'session.secure' => parse_url($url, PHP_URL_SCHEME) === 'https',
            'session.http_only' => true,
            'session.encrypt' => true,
            'filesystems.disks.local.root' => $root.'/private',
            'filesystems.disks.public.root' => $root.'/public',
        ];

        return self::withConfig($settings, $callback);
    }

    public static function central(callable $callback): mixed
    {
        return self::withConfig([
            'session.driver' => 'file',
            'session.files' => storage_path('framework/platform-sessions'),
            'session.cookie' => self::cookieName('pos_platform', config('tenancy.origin')),
            'session.domain' => null,
            'session.path' => '/',
            'session.secure' => parse_url(config('tenancy.origin'), PHP_URL_SCHEME) === 'https',
            'session.http_only' => true,
            'session.encrypt' => true,
            'session.lifetime' => 120,
            'cache.limiter' => 'file',
        ], $callback);
    }

    private static function cookieName(string $name, string $url): string
    {
        return (parse_url($url, PHP_URL_SCHEME) === 'https' ? '__Host-' : '').$name;
    }

    private static function withConfig(array $config, callable $callback): mixed
    {
        $original = [];
        foreach ($config as $key => $value) {
            $original[$key] = config($key);
        }

        config($config);
        self::resetResolvedServices();

        try {
            return $callback();
        } finally {
            if (isset($config['tenancy.current'])) {
                DB::purge(self::CONNECTION);
            }
            config($original);
            self::resetResolvedServices();
        }
    }

    private static function resetResolvedServices(): void
    {
        Auth::forgetGuards();
        Cache::forgetDriver('database');
        Storage::forgetDisk(['local', 'public']);
        app('session')->forgetDrivers();

        foreach (['cache.store', 'session.store', \Illuminate\Cache\RateLimiter::class, 'cookie', 'db.schema'] as $service) {
            app()->forgetInstance($service);
            Facade::clearResolvedInstance($service);
        }

        $permissions = app(PermissionRegistrar::class);
        $permissions->clearPermissionsCollection();
        $permissions->initializeCache();
    }
}
