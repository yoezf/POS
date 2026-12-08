<?php

namespace App\Http\Middleware;

use App\Support\Plan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Staff accounts beyond the package's number of users are paused (newest first) until the package grows again. */
class EnsureSeatInPlan
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->attributes->get('platform_host')) {
            return $next($request);
        }

        $user = $request->user();
        if ($user && !Plan::userAllowed($user)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $msg = 'Akun Anda dijeda karena jumlah pengguna melebihi paket usaha ini. Hubungi pemilik.';
            return $request->expectsJson()
                ? response()->json(['message' => $msg], 403)
                : redirect()->route('login')->withErrors(['username' => $msg]);
        }
        return $next($request);
    }
}
