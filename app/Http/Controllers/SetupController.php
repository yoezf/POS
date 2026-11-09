<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Panduan Awal: business details and the first outlet, then the next steps before the first sale. */
class SetupController extends Controller
{
    public function show()
    {
        return view('setup.show', [
            's' => Setting::allValues(),
            'chosen' => Setting::paymentMethods(),
            'outlet' => Outlet::orderBy('id')->first() ?? new Outlet(),
        ]);
    }

    public function store(Request $request)
    {
        $outlet = $request->validate([
            'outlet_name' => ['required', 'string', 'max:100'],
            'outlet_address' => ['nullable', 'string', 'max:255'],
            'outlet_phone' => ['nullable', 'string', 'max:30'],
        ]);

        DB::transaction(function () use ($request, $outlet) {
            SettingController::save($request);
            Outlet::updateOrCreate(['id' => Outlet::orderBy('id')->value('id')], [
                'name' => $outlet['outlet_name'],
                'address' => $outlet['outlet_address'] ?? null,
                'phone' => $outlet['outlet_phone'] ?? null,
                'is_active' => true,
            ]);
            Setting::put(['setup_completed_at' => now()->toDateTimeString()]);
        });

        return redirect()->route('setup.show')->with('setup_done', true);
    }

    public function skip()
    {
        Setting::put(['setup_completed_at' => now()->toDateTimeString()]);
        return redirect()->route('dashboard');
    }
}
