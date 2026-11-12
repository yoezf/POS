<?php

namespace App\Http\Controllers;

use App\Models\QrisPayment;
use App\Services\QrisException;
use App\Services\QrisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** The kasir side of dynamic QRIS: ask for a code, poll until it is paid, show the picture. */
class QrisController extends Controller
{
    public function __construct(private QrisService $qris)
    {
    }

    public function create(Request $request)
    {
        abort_unless(QrisService::configured(), 404);
        $data = $request->validate(['amount' => ['required', 'integer', 'min:1', 'max:100000000']], ['amount.integer' => 'Nominal QRIS harus bilangan bulat rupiah.']);
        $allowed = $request->user()->outletIds();
        $outletId = (int) $request->input('outlet', $allowed[0] ?? 0);
        abort_unless(in_array($outletId, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');

        try {
            $p = $this->qris->create($request->user(), $outletId, (int) $data['amount'], 'Kasir ' . $request->user()->name);
        } catch (QrisException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
        return response()->json($p->toArray());
    }

    public function status(Request $request, QrisPayment $payment)
    {
        $this->guard($request, $payment);
        // The provider is asked at most every 2 seconds per charge, however many screens poll.
        if ($payment->status === 'pending' && Cache::add('qris:poll:' . $payment->id, 1, 2)) {
            try {
                $this->qris->refresh($payment);
            } catch (QrisException) {
                // a hiccup: the screen keeps waiting and asks again
            }
        }
        return response()->json($payment->fresh()->toArray());
    }

    public function image(Request $request, QrisPayment $payment)
    {
        $this->guard($request, $payment);
        try {
            return response($this->qris->image($payment), 200, ['Content-Type' => 'image/png', 'Cache-Control' => 'private, max-age=600']);
        } catch (QrisException $e) {
            abort(404, $e->getMessage());
        }
    }

    public function simulate(Request $request, QrisPayment $payment)
    {
        $this->guard($request, $payment);
        try {
            return response()->json($this->qris->simulate($payment)->toArray());
        } catch (QrisException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function guard(Request $request, QrisPayment $payment): void
    {
        abort_unless(in_array($payment->outlet_id, $request->user()->outletIds(), true), 404);
    }
}
