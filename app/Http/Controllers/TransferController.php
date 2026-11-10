<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Models\Outlet;
use App\Models\Transfer;
use App\Services\StockOpsService;
use Illuminate\Http\Request;

class TransferController extends Controller
{
    use PicksOutlet;

    public function index(Request $request)
    {
        $mine = $request->user()->outletIds();
        $transfers = Transfer::with('from', 'to', 'user')
            ->where(fn ($q) => $q->whereIn('from_outlet_id', $mine)->orWhereIn('to_outlet_id', $mine))
            ->latest('id')->limit(100)->get();
        return view('stockops.transfers', ['transfers' => $transfers, 'mine' => $mine]);
    }

    public function create(Request $request)
    {
        $from = $this->pickOutlet($request);
        return view('stockops.transfer-form', [
            'outlet' => $from,
            'outlets' => $this->myOutlets($request),
            'destinations' => Outlet::where('is_active', true)->where('id', '!=', $from->id)->orderBy('name')->get(),
        ] + PurchaseController::itemChoices());
    }

    public function store(Request $request, StockOpsService $ops)
    {
        $from = $this->pickOutlet($request);
        $data = $request->validate([
            'to_outlet_id' => ['required', 'integer'],
            'note' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
        ], ['lines.required' => 'Tambahkan minimal satu barang.']);
        $transfer = $ops->sendTransfer($request->user(), $from->id, (int) $data['to_outlet_id'], $data['note'] ?? null, $data['lines']);
        return redirect()->route('transfers.show', $transfer)->with('ok', "Transfer {$transfer->number} dikirim. Stok {$from->name} sudah berkurang.");
    }

    public function show(Request $request, Transfer $transfer)
    {
        $mine = $request->user()->outletIds();
        abort_unless(in_array($transfer->from_outlet_id, $mine, true) || in_array($transfer->to_outlet_id, $mine, true), 404);
        return view('stockops.transfer-show', [
            'transfer' => $transfer->load('items.product.unit', 'from', 'to', 'user', 'receiver'),
            'canReceive' => $transfer->status === 'sent' && in_array($transfer->to_outlet_id, $mine, true),
            'canCancel' => $transfer->status === 'sent' && in_array($transfer->from_outlet_id, $mine, true),
        ]);
    }

    public function receive(Request $request, Transfer $transfer, StockOpsService $ops)
    {
        $data = $request->validate(['received' => ['array'], 'received.*' => ['nullable', 'numeric', 'min:0']]);
        $ops->receiveTransfer($transfer, $request->user(), $data['received'] ?? []);
        return redirect()->route('transfers.show', $transfer)->with('ok', 'Barang diterima, stok sudah masuk.');
    }

    public function cancel(Request $request, Transfer $transfer, StockOpsService $ops)
    {
        $ops->cancelTransfer($transfer, $request->user());
        return redirect()->route('transfers.show', $transfer)->with('ok', 'Transfer dibatalkan, stok kembali ke outlet pengirim.');
    }
}
