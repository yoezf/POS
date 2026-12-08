<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('tenancy.enabled')) {
            return $next($request);
        }

        $host = $request->getHost();
        if ($host === parse_url(config('tenancy.origin'), PHP_URL_HOST)) {
            $request->attributes->set('platform_host', true);

            return Tenancy::central(fn () => $next($request));
        }

        $domain = preg_quote(config('tenancy.domain'), '/');
        abort_unless(preg_match('/^([a-z0-9-]{1,40})\\.'.$domain.'$/D', $host, $matches), 404);
        $tenant = Tenant::where('slug', $matches[1])->firstOrFail();
        abort_unless($tenant->status === 'active', 503, 'Akses UMKM sedang dijeda. Hubungi pengelola.');

        return Tenancy::run($tenant, fn () => $next($request));
    }
}
