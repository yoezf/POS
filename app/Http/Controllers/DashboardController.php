<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        // A new business is walked through Panduan Awal first.
        if (!Setting::get('setup_completed_at') && $request->user()->can('settings.manage')) {
            return redirect()->route('setup.show');
        }

        return view('dashboard');
    }
}
