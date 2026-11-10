<?php

namespace App\Services;

use App\Models\KitchenTicket;
use App\Models\Sale;

/**
 * Sends a sale's kitchen items as a ticket. A line is identified by product, toppings and note;
 * what was already sent is remembered on the sale, so saving a bill again sends only what is new.
 */
class KitchenService
{
    /** @param array $lines priced lines from SaleService (product, qty, note, toppings[]) */
    public function sendNew(Sale $sale, array $lines): ?KitchenTicket
    {
        $sent = $sale->kitchen_sent ?? [];
        $now = [];
        $info = [];
        foreach ($lines as $line) {
            if (!$line['product']->to_kitchen) {
                continue;
            }
            $toppings = collect($line['toppings'])->map(fn ($t) => [$t['product']->id, round($t['qty'] / max($line['qty'], 0.001), 3), $t['product']->name])->sortBy(0)->values();
            $key = $line['product']->id . '|' . $toppings->map(fn ($t) => $t[0] . 'x' . $t[1])->implode(',') . '|' . ($line['note'] ?? '');
            $now[$key] = ($now[$key] ?? 0) + $line['qty'];
            $info[$key] = [
                'name' => $line['product']->name,
                'note' => $line['note'],
                'toppings' => $toppings->map(fn ($t) => ltrim($t[2], '+ ') . ($t[1] != 1 ? ' x' . rtrim(rtrim(number_format($t[1], 3, ',', ''), '0'), ',') : ''))->all(),
            ];
        }

        $items = [];
        foreach ($now as $key => $qty) {
            $new = round($qty - ($sent[$key] ?? 0), 3);
            if ($new > 0) {
                $items[] = ['qty' => $new == floor($new) ? (int) $new : $new] + $info[$key];
            }
        }
        // Keep the larger of sent / now: lowering a bill does not "unsend" what the kitchen already made.
        foreach ($now as $key => $qty) {
            $sent[$key] = max($sent[$key] ?? 0, $qty);
        }
        $sale->forceFill(['kitchen_sent' => $sent])->save();

        if (!$items) {
            return null;
        }
        return KitchenTicket::create([
            'outlet_id' => $sale->outlet_id, 'sale_id' => $sale->id,
            'label' => ($sale->label ?: $sale->number) . ($sale->takeaway ? ' · BUNGKUS' : ''), 'items' => $items,
        ]);
    }
}
