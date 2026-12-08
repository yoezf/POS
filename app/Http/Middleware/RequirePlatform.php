<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RequirePlatform
{
    public function handle(Request $request, Closure $next, string $access = 'host'): Response
    {
        abort_unless($request->attributes->get('platform_host'), 404);

        if ($access === 'admin' && !Auth::guard('platform')->check()) {
            return redirect()->guest(route('platform.login'));
        }

        return $next($request);
    }
}
