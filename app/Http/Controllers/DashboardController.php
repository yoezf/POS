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
            // Up to the same hour yesterday: this morning against all of yesterday would always look like a drop.
            'yesterday' => $reports->netBetween($ids, $today->copy()->subDay(), now()->subDay()),
            'month' => $reports->sales($ids, $today->copy()->startOfMonth(), $today)['net'],
            'top' => $reports->bestSellers($ids, $today, $today, 5),
            'daily' => $reports->daily($ids, $today->copy()->subDays(13), $today),
            'hourly' => $reports->hourly($ids, $today),
            'monthProfit' => $request->user()->can('reports.finance') && \App\Support\Plan::has('reports')
                ? $reports->profit($ids, $today->copy()->startOfMonth(), $today) : null,
            'outletCount' => count($ids),
            'attention' => $this->attention($request, $ids),
        ]);
    }

    /** "Perlu perhatian": thin margins, open bills deleted after the kitchen had them, items running out. */
    private function attention(Request $request, array $ids): ?array
    {
        if (!\App\Support\Plan::has('alerts') || !$request->user()->can('reports.finance')) {
            return null;
        }
        $insights = app(\App\Services\InsightService::class);
        return [
            'margins' => $insights->marginAlerts()->take(5),
            'deleted' => \App\Models\DeletedBill::whereIn('outlet_id', $ids)->where('kitchen', true)->where('created_at', '>=', today())->count(),
            'low' => collect($ids)->sum(fn ($id) => $insights->shoppingList($id)->flatten(1)->count()),
        ];
    }
}
