<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\ReportService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ReportService $reports)
    {
        // A new business is walked through Panduan Awal first.
        if (!Setting::get('setup_completed_at') && $request->user()->can('settings.manage')) {
            return redirect()->route('setup.show');
        }

        // Today's numbers only for whoever may see the sales reports.
        if (!$request->user()->can('reports.sales') || !($ids = $request->user()->outletIds())) {
            return view('dashboard');
        }
        $today = today();
        return view('dashboard', [
            'today' => $reports->sales($ids, $today, $today),
            'yesterday' => $reports->sales($ids, $today->copy()->subDay(), $today->copy()->subDay())['net'],
            'month' => $reports->sales($ids, $today->copy()->startOfMonth(), $today)['net'],
            'top' => $reports->bestSellers($ids, $today, $today, 5),
        ]);
    }
}
