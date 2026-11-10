<?php

namespace App\Http\Controllers;

use App\Models\KitchenTicket;
use App\Models\Outlet;
use App\Models\Setting;
use Illuminate\Http\Request;

/** Layar Dapur: tickets still to make, oldest first; the kitchen taps Siap. Plus the printed kitchen ticket. */
class KitchenController extends Controller
{
    private function outletId(Request $request): int
    {
        $allowed = $request->user()->outletIds();
        abort_if(!$allowed, 403, 'Belum ada outlet aktif.');
        $id = (int) $request->input('outlet', $allowed[0]);
        abort_unless(in_array($id, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        return $id;
    }

    private function ticket(Request $request, KitchenTicket $ticket): KitchenTicket
    {
        abort_unless(in_array($ticket->outlet_id, $request->user()->outletIds(), true), 404);
        return $ticket;
    }

    public function show(Request $request)
    {
        $outletId = $this->outletId($request);
        return view('kitchen.show', [
            'outlet' => Outlet::findOrFail($outletId),
            'outlets' => Outlet::whereIn('id', $request->user()->outletIds())->orderBy('name')->get(['id', 'name']),
            'urls' => ['data' => route('kitchen.data', ['outlet' => $outletId]), 'base' => url('/dapur')],
            'businessName' => Setting::get('business_name'),
        ]);
    }

    public function data(Request $request)
    {
        $outletId = $this->outletId($request);
        $map = fn (KitchenTicket $t) => [
            'id' => $t->id, 'label' => $t->label, 'items' => $t->items, 'at' => $t->created_at->toIso8601String(),
            'void' => $t->sale?->status === 'void',
        ];
        $waiting = KitchenTicket::with('sale:id,status')->where('outlet_id', $outletId)->whereNull('ready_at')
            ->where('created_at', '>=', now()->subDay())->orderBy('id')->get()->map($map);
        $ready = KitchenTicket::with('sale:id,status')->where('outlet_id', $outletId)->where('ready_at', '>=', now()->subMinutes(30))
            ->orderByDesc('ready_at')->limit(12)->get()->map($map);

        return response()->json(['waiting' => $waiting, 'ready' => $ready, 'now' => now()->toIso8601String()]);
    }

    public function ready(Request $request, KitchenTicket $ticket)
    {
        $ticket = $this->ticket($request, $ticket);
        $ready = $request->boolean('ready', true);
        $ticket->update(['ready_at' => $ready ? now() : null, 'ready_by' => $ready ? $request->user()->id : null]);
        return response()->json(['ok' => true]);
    }

    /** Printed kitchen ticket: big text, no prices. */
    public function print(Request $request, KitchenTicket $ticket)
    {
        $ticket = $this->ticket($request, $ticket);
        return view('kitchen.ticket', ['ticket' => $ticket, 'lines' => self::lines($ticket), 'paper' => Setting::get('receipt_paper')]);
    }

    public function escpos(Request $request, KitchenTicket $ticket)
    {
        $ticket = $this->ticket($request, $ticket);
        // ESC ! 0x30: double height and width for the items, so they read from a distance.
        $text = "\x1B\x40\x1B\x21\x30" . iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', implode("\n", self::lines($ticket))) . "\x1B\x21\x00\n\n\n\x1D\x56\x41\x03";
        return response()->json(['intent' => 'intent:base64,' . base64_encode($text) . '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;']);
    }

    /** @return string[] */
    public static function lines(KitchenTicket $ticket): array
    {
        $out = [mb_strtoupper($ticket->label), $ticket->created_at->format('H:i'), str_repeat('-', 16)];
        foreach ($ticket->items as $item) {
            $out[] = $item['qty'] . 'x ' . mb_strtoupper($item['name']);
            foreach ($item['toppings'] ?? [] as $t) {
                $out[] = '  + ' . $t;
            }
            if (!empty($item['note'])) {
                $out[] = '  * ' . $item['note'];
            }
        }
        return $out;
    }
}
