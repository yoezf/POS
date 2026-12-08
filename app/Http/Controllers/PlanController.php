<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\User;
use App\Support\Plan;
use App\Support\Tenancy;
use Illuminate\Http\Request;

/** The business's package: what it has, what each package adds, and where the owner pastes a license code. */
class PlanController extends Controller
{
    public function show(Request $request)
    {
        return view('plan.show', [
            'status' => Plan::status(),
            'asked' => array_key_exists((string) $request->query('fitur'), config('pos.features')) ? $request->query('fitur') : null,
            'outletCount' => Outlet::where('is_active', true)->count(),
            'userCount' => User::where('is_active', true)->count(),
        ]);
    }

    public function license(Request $request)
    {
        abort_if(Tenancy::current(), 403, 'Paket usaha ini dikelola melalui admin pusat.');

        $code = trim((string) $request->validate(['license' => ['required', 'string', 'max:2000']], ['license.required' => 'Tempel kode lisensi dulu.'])['license']);
        [$license, $error] = Plan::verify($code);
        if (!$license) {
            return back()->withErrors(['license' => $error])->withInput();
        }
        Setting::put(['license_key' => $code]);
        $label = config("pos.plans.{$license['plan']}.label");
        return redirect()->route('plan.show')->with('ok', "Lisensi paket {$label} aktif sampai " . \Illuminate\Support\Carbon::parse($license['until'])->format('d/m/Y') . '.');
    }
}
