<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy;
use App\Support\TenantAddress;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('tenancy.enabled')) {
            return $next($request);
        }

        $tenant = $this->tenant($request);
        if ($tenant === null) {
            $request->attributes->set('platform_host', true);

            return Tenancy::central(fn () => $next($request));
        }

        abort_unless($tenant->status === 'active', 503, 'Akses UMKM sedang dijeda. Hubungi pengelola.');

        return Tenancy::run($tenant, function () use ($request, $next) {
            if (TenantAddress::usesIp()) {
                // A browser sends cookies to the same host even when the port differs.
                $request->cookies->remove(Auth::guard('web')->getRecallerName());
            }

            return $next($request);
        });
    }

    /** The admin address has no tenant. */
    private function tenant(Request $request): ?Tenant
    {
        $host = $request->getHost();
        if (TenantAddress::usesIp()) {
            $origin = TenantAddress::ipOrigin();
            abort_unless($host === $origin['host'] && $request->getScheme() === $origin['scheme'], 404);
            $port = (int) $request->getPort();
            if ($port === $origin['port']) {
                return null;
            }

            $tenant = TenantAddress::tenantOnPort($port);
            abort_unless($tenant, 404);

            return $tenant;
        }

        if ($host === parse_url(config('tenancy.origin'), PHP_URL_HOST)) {
            return null;
        }

        $domain = preg_quote(config('tenancy.domain'), '/');
        abort_unless(preg_match('/^([a-z0-9-]{1,40})\\.'.$domain.'$/D', $host, $matches), 404);

        return Tenant::where('slug', $matches[1])->firstOrFail();
    }
}
