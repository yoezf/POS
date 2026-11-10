<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\Setting;
use App\Support\ReceiptText;
use Illuminate\Http\Request;

/** A sale's receipt: print page, ESC/POS for a Bluetooth printer (RawBT), WhatsApp text. */
class ReceiptController extends Controller
{
    private function allowed(Request $request, Sale $sale): Sale
    {
        abort_unless(in_array($sale->outlet_id, $request->user()->outletIds(), true), 404);
        abort_if($sale->status === 'open', 404);
        return $sale;
    }

    public function show(Request $request, Sale $sale)
    {
        $this->allowed($request, $sale);
        return view('pos.receipt', ['lines' => ReceiptText::lines($sale), 'paper' => Setting::get('receipt_paper'), 'sale' => $sale]);
    }

    /** Link for the RawBT app on Android, which sends the bytes to the paired Bluetooth printer. */
    public function escpos(Request $request, Sale $sale)
    {
        $this->allowed($request, $sale);
        $intent = 'intent:base64,' . base64_encode(ReceiptText::escpos($sale)) . '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
        return response()->json(['intent' => $intent]);
    }

    public function whatsapp(Request $request, Sale $sale)
    {
        $this->allowed($request, $sale);
        $text = "Struk " . Setting::get('business_name') . "\n```\n" . implode("\n", ReceiptText::lines($sale, 32)) . "\n```";
        return response()->json(['text' => $text]);
    }
}
