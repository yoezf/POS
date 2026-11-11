<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Sale;
use App\Services\ApprovalService;
use App\Services\SaleService;
use Illuminate\Http\Request;

/** Today's (or a chosen day's) sales of an outlet: detail, reprint, void with a reason. */
class SaleController extends Controller
{
    public function index(Request $request)
    {
        $allowed = $request->user()->outletIds();
        $outletId = (int) $request->input('outlet', $allowed[0] ?? 0);
        abort_unless(in_array($outletId, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        $day = $request->date('tanggal') ?? now();

        $sales = Sale::with('user')->where('outlet_id', $outletId)->whereIn('status', ['paid', 'void'])
            ->whereDate('paid_at', $day)
            ->when(!$request->user()->can('reports.sales'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->latest('paid_at')->get();

        return view('sales.index', [
            'sales' => $sales, 'day' => $day,
            'outlet' => Outlet::findOrFail($outletId),
            'outlets' => Outlet::whereIn('id', $allowed)->orderBy('name')->get(),
        ]);
    }

    public function show(Request $request, Sale $sale)
    {
        abort_unless(in_array($sale->outlet_id, $request->user()->outletIds(), true) && $sale->status !== 'open', 404);
        abort_unless($sale->user_id === $request->user()->id || $request->user()->can('reports.sales'), 403);
        return view('sales.show', ['sale' => $sale->load('items.toppings', 'payments', 'user', 'outlet')]);
    }

    public function void(Request $request, Sale $sale, SaleService $sales, ApprovalService $approvals)
    {
        abort_unless(in_array($sale->outlet_id, $request->user()->outletIds(), true), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], ['reason.required' => 'Tulis alasan pembatalan.']);
        $approver = $approvals->resolve($request->user(), 'pos.void', $sale->outlet_id, $request->input('pin'));
        $sales->void($sale, $request->user(), $data['reason']);
        $approvals->log($request->user(), $approver, 'void', $sale->outlet_id, $sale->number, $data['reason']);
        return redirect()->route('sales.show', $sale)->with('ok', "Penjualan {$sale->number} dibatalkan. Stok bahannya sudah dikembalikan.");
    }
}
