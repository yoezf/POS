<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequirePosHost
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->attributes->get('platform_host'), 404);

        return $next($request);
    }
}
