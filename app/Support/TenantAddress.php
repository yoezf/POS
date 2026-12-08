<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;
use LogicException;

class TenantAddress
{
    public static function usesIp(): bool
    {
        return config('tenancy.enabled') && config('tenancy.ip_preview');
    }

    public static function ipOrigin(): array
    {
        $origin = parse_url(config('tenancy.origin'));
        $host = $origin['host'] ?? '';
        $scheme = $origin['scheme'] ?? '';

        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || !in_array($scheme, ['http', 'https'], true)
            || ($scheme === 'http' && !str_starts_with($host, '127.'))
            || (isset($origin['path']) && $origin['path'] !== '/')
            || isset($origin['user']) || isset($origin['query']) || isset($origin['fragment'])) {
            throw new LogicException('Mode IP memerlukan TENANCY_ORIGIN berupa alamat IPv4. Gunakan HTTPS untuk IP selain loopback.');
        }

        return $origin + ['port' => $scheme === 'https' ? 443 : 80];
    }

    /** @return array<string, int> */
    public static function ipPorts(): array
    {
        $ports = [];
        $adminPort = self::ipOrigin()['port'];
        $entries = trim((string) config('tenancy.ip_tenants'));

        foreach ($entries === '' ? [] : explode(',', $entries) as $entry) {
            if (!preg_match('/^([a-z0-9]+(?:-[a-z0-9]+)*):([1-9][0-9]{0,4})$/D', trim($entry), $parts)) {
                throw new LogicException('Gunakan format slug:port untuk TENANCY_IP_TENANTS.');
            }

            [, $slug, $number] = $parts;
            $port = (int) $number;
            if (strlen($slug) > 40 || isset($ports[$slug]) || $port < 1024 || $port > 65535
                || $port === $adminPort || in_array($port, $ports, true)) {
                throw new LogicException('Setiap UMKM uji memerlukan slug dan port unik antara 1024 dan 65535, terpisah dari port admin.');
            }
            $ports[$slug] = $port;
        }

        return $ports;
    }

    /** @return array{int, int}|null */
    public static function ipRange(): ?array
    {
        $range = trim((string) config('tenancy.ip_port_range'));
        if ($range === '') {
            return null;
        }

        if (!preg_match('/^([1-9][0-9]{3,4})-([1-9][0-9]{3,4})$/D', $range, $bounds)) {
            throw new LogicException('Gunakan format port-awal-port-akhir untuk TENANCY_IP_PORT_RANGE.');
        }

        $first = (int) $bounds[1];
        $last = (int) $bounds[2];
        if ($first < 1024 || $first > $last || $last > 65535) {
            throw new LogicException('Rentang port UMKM harus berurutan dan berada di antara 1024 dan 65535.');
        }

        foreach ([self::ipOrigin()['port'], ...array_values(self::ipPorts())] as $reserved) {
            if ($first <= $reserved && $reserved <= $last) {
                throw new LogicException('Rentang port UMKM harus terpisah dari port admin dan port lama.');
            }
        }

        return [$first, $last];
    }

    /** @return list<int> */
    public static function availablePorts(): array
    {
        $range = self::ipRange();
        if (!$range) {
            return [];
        }

        return array_values(array_diff(range(...$range), Tenant::whereBetween('preview_port', $range)->pluck('preview_port')->all()));
    }

    public static function tenantOnPort(int $port): ?Tenant
    {
        $slug = array_search($port, self::ipPorts(), true);
        if ($slug !== false) {
            return Tenant::where('slug', (string) $slug)->first();
        }

        $range = self::ipRange();

        return $range && $range[0] <= $port && $port <= $range[1]
            ? Tenant::where('preview_port', $port)->first()
            : null;
    }

    public static function createOnIp(array $attributes, ?int $requestedPort): Tenant
    {
        return Cache::store('file')->lock('platform-ip-port', 10)->block(5, function () use ($attributes, $requestedPort) {
            $slug = $attributes['slug'];
            if (Tenant::where('slug', $slug)->exists()) {
                throw ValidationException::withMessages(['slug' => 'Kode UMKM ini sudah dipakai.']);
            }

            if (isset(self::ipPorts()[$slug])) {
                if ($requestedPort !== null) {
                    throw ValidationException::withMessages(['preview_port' => 'Kode ini sudah memiliki port. Pilih Otomatis untuk memakai port tersebut.']);
                }

                return Tenant::create($attributes);
            }

            $available = self::availablePorts();
            $port = $requestedPort ?? ($available[0] ?? null);
            if ($port === null || !in_array($port, $available, true)) {
                throw ValidationException::withMessages([
                    'preview_port' => $available ? 'Port ini tidak tersedia. Pilih port lain atau Otomatis.' : 'Semua port uji sudah dipakai.',
                ]);
            }

            return Tenant::create($attributes + ['preview_port' => $port]);
        });
    }

    public static function url(string $slug, ?int $assignedPort): ?string
    {
        if (self::usesIp()) {
            $port = self::ipPorts()[$slug] ?? null;
            $range = self::ipRange();
            if (!$port && $assignedPort !== null && $range && $range[0] <= $assignedPort && $assignedPort <= $range[1]) {
                $port = $assignedPort;
            }
            $origin = self::ipOrigin();

            return $port ? "{$origin['scheme']}://{$origin['host']}:{$port}" : null;
        }

        $origin = parse_url(config('tenancy.origin'));
        $port = isset($origin['port']) ? ':'.$origin['port'] : '';

        return $origin['scheme'].'://'.$slug.'.'.config('tenancy.domain').$port;
    }
}
