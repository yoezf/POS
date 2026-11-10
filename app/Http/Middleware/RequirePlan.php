<?php

namespace App\Http\Middleware;

use App\Support\Plan;
use Closure;
use Illuminate\Http\Request;

/** route()->middleware('plan:kitchen'): the page belongs to a higher package; show what that package offers. */
class RequirePlan
{
    public function handle(Request $request, Closure $next, string $feature)
    {
        if (Plan::has($feature)) {
            return $next($request);
        }
        $label = config('pos.plans.' . Plan::requiredFor($feature) . '.label');
        if ($request->expectsJson()) {
            return response()->json(['message' => "Fitur ini ada di paket {$label}."], 403);
        }
        return redirect()->route('plan.show', ['fitur' => $feature]);
    }
}
