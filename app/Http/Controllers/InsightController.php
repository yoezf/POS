<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Models\Setting;
use App\Services\InsightService;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Ringkasan harian, pengawasan kasir and daftar belanja. */
class InsightController extends Controller
{
    use PicksOutlet;

    public function __construct(private InsightService $insights)
    {
    }

    public function summary(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        $day = $request->date('tanggal') ?? today();
        return view('insights.summary', [
            'outlet' => $outlet, 'outlets' => $this->myOutlets($request), 'day' => $day,
            'text' => $this->insights->dailySummary($outlet, $day),
            'ready' => WhatsApp::ready(), 'recipients' => WhatsApp::recipients(),
            'last' => json_decode((string) Setting::get('summary_last'), true),
        ]);
    }

    public function sendSummary(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        $day = $request->date('tanggal') ?? today();
        $error = WhatsApp::send(WhatsApp::recipients(), $this->insights->dailySummary($outlet, $day));
        return back()->with($error ? 'warn' : 'ok', $error ?? 'Ringkasan terkirim ke WhatsApp owner.');
    }

    public function cashiers(Request $request)
    {
        $outlets = $this->myOutlets($request);
        $pick = $request->input('outlet', 'semua');
        abort_unless($pick === 'semua' || $outlets->contains('id', (int) $pick), 403);
        $to = $request->date('sampai') ?? today();
        $from = $request->date('dari') ?? $to->copy()->startOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        $ids = $pick === 'semua' ? $outlets->pluck('id')->all() : [(int) $pick];
        return view('insights.cashiers', [
            'outlets' => $outlets, 'outlet' => $pick === 'semua' ? 'semua' : (int) $pick, 'from' => $from, 'to' => $to,
            'rows' => $this->insights->cashiers($ids, $from, $to),
            'approvals' => \App\Models\Approval::with('requester', 'approver')->whereIn('outlet_id', $ids)
                ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->latest()->limit(100)->get(),
        ]);
    }

    public function shopping(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        return view('insights.shopping', [
            'outlet' => $outlet, 'outlets' => $this->myOutlets($request), 'groups' => $this->insights->shoppingList($outlet->id),
        ]);
    }
}
