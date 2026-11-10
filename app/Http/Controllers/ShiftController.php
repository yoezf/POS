<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\Shift;
use App\Services\SaleService;
use Illuminate\Http\Request;

/** The cashier's own shift (summary, blind count to close) and the shift history for whoever sees finance reports. */
class ShiftController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    public function show(Request $request)
    {
        $allowed = $request->user()->outletIds();
        $outletId = (int) $request->input('outlet', $allowed[0] ?? 0);
        abort_unless(in_array($outletId, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        $shift = $this->sales->currentShift($request->user(), $outletId);

        $history = Shift::with('user', 'outlet')->whereNotNull('closed_at')
            ->when(!$request->user()->can('reports.finance'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->whereIn('outlet_id', $allowed)->latest('closed_at')->limit(30)->get();

        return view('shift.show', [
            'outlet' => Outlet::findOrFail($outletId),
            'shift' => $shift,
            'summary' => $shift ? $this->sales->shiftSummary($shift) : null,
            'history' => $history,
            'methods' => Setting::PAYMENT_METHODS,
        ]);
    }

    public function close(Request $request, Shift $shift)
    {
        abort_unless($shift->user_id === $request->user()->id || $request->user()->can('reports.finance'), 403);
        $data = $request->validate([
            'counted_cash' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['counted_cash.required' => 'Hitung uang di laci lalu isi jumlahnya.']);

        $closed = $this->sales->closeShift($shift, (float) $data['counted_cash'], $data['note'] ?? null);
        $diff = $closed->difference();
        $msg = 'Shift ditutup. ' . ($diff == 0 ? 'Uang di laci pas.' : ($diff > 0 ? 'Lebih ' : 'Kurang ') . 'Rp' . number_format(abs($diff), 0, ',', '.') . '.');
        return redirect()->route('shift.show', ['outlet' => $shift->outlet_id])->with('ok', $msg);
    }
}
