<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\ReceiptText;

/** Check a new device before opening: receipt printer (browser or Bluetooth), sound, screen. */
class DeviceTestController extends Controller
{
    public function show()
    {
        return view('device.test', ['paper' => Setting::get('receipt_paper') === '80' ? '80' : '58']);
    }

    public function receipt()
    {
        return view('pos.receipt', ['lines' => ReceiptText::testLines(), 'paper' => Setting::get('receipt_paper'), 'title' => 'Tes printer']);
    }

    /** Same RawBT link the kasir uses, with the test slip. */
    public function escpos()
    {
        $intent = 'intent:base64,' . base64_encode(ReceiptText::bytes(ReceiptText::testLines())) . '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
        return response()->json(['intent' => $intent]);
    }
}
