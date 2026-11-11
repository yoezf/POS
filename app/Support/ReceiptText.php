<?php

namespace App\Support;

use App\Models\Sale;
use App\Models\Setting;

/**
 * The receipt as plain text lines at a fixed width (58 mm = 32 characters, 80 mm = 48):
 * printed as ESC/POS on a Bluetooth printer and sent as a WhatsApp message.
 */
class ReceiptText
{
    public static function width(): int
    {
        return Setting::get('receipt_paper') === '80' ? 48 : 32;
    }

    public static function money(float $v): string
    {
        return number_format($v, 0, ',', '.');
    }

    /** @return string[] */
    public static function lines(Sale $sale, ?int $width = null): array
    {
        $w = $width ?? self::width();
        $sale->loadMissing('items.toppings', 'payments', 'outlet', 'user');
        $center = fn (string $t) => str_pad(mb_substr($t, 0, $w), $w, ' ', STR_PAD_BOTH);
        $pair = function (string $left, string $right) use ($w): string {
            $space = $w - mb_strlen($right) - 1;
            $left = mb_strlen($left) > $space ? mb_substr($left, 0, $space) : $left;
            return $left . str_repeat(' ', max(1, $w - mb_strlen($left) - mb_strlen($right))) . $right;
        };
        $rule = str_repeat('-', $w);

        $out = [$center(mb_strtoupper(Setting::get('business_name')))];
        foreach ([$sale->outlet->name, $sale->outlet->address, $sale->outlet->phone] as $t) {
            if ($t) {
                foreach (mb_str_split($t, $w) as $chunk) {
                    $out[] = $center($chunk);
                }
            }
        }
        $out[] = $rule;
        $out[] = $pair($sale->number, ($sale->paid_at ?? $sale->created_at)->format('d/m/y H:i'));
        $out[] = 'Kasir: ' . mb_substr($sale->user->name, 0, $w - 7);
        if ($sale->label) {
            $out[] = 'Bill: ' . mb_substr($sale->label, 0, $w - 6);
        }
        if ($sale->takeaway) {
            $out[] = 'BUNGKUS';
        }
        $out[] = $rule;

        foreach ($sale->items->whereNull('parent_id') as $item) {
            $out[] = $pair(self::qty($item->qty) . 'x ' . $item->name, self::money($item->total));
            foreach ($item->toppings as $t) {
                $out[] = $pair('  ' . $t->name . ' ' . self::qty($t->qty) . 'x', self::money($t->total));
            }
            if ($item->note) {
                foreach (mb_str_split('  * ' . $item->note, $w) as $chunk) {
                    $out[] = $chunk;
                }
            }
        }
        $out[] = $rule;
        foreach (self::totals($sale) as [$label, $amount]) {
            $out[] = $pair($label, $amount);
        }
        foreach ($sale->payments as $p) {
            $out[] = $pair($p->label(), self::money($p->method === 'cash' ? $p->amount + $sale->change : $p->amount));
        }
        if ($sale->change > 0) {
            $out[] = $pair('Kembali', self::money($sale->change));
        }
        if ($sale->status === 'void') {
            $out[] = $center('*** DIBATALKAN ***');
        }
        if ($footer = trim((string) Setting::get('receipt_footer'))) {
            $out[] = $rule;
            foreach (mb_str_split($footer, $w) as $chunk) {
                $out[] = $center($chunk);
            }
        }
        return $out;
    }

    /**
     * The total block as [label, amount] rows: subtotal, discount, service and tax added on top, TOTAL,
     * then service and tax that were already inside the prices. Shared by the receipt and the sale page.
     */
    public static function totals(Sale $sale): array
    {
        $pct = fn (float $r) => rtrim(rtrim(number_format($r, 2, ',', ''), '0'), ',') . '%';
        $added = !$sale->tax_included && ($sale->service > 0 || $sale->tax > 0);
        $rows = [];
        if ($sale->discount > 0 || $added) {
            $rows[] = ['Subtotal', self::money($sale->subtotal)];
        }
        if ($sale->discount > 0) {
            $rows[] = [$sale->discount_label ?: 'Diskon', '-' . self::money($sale->discount)];
        }
        $charges = [];
        if ($sale->service > 0) {
            $charges[] = ['Service ' . $pct($sale->service_rate), self::money($sale->service)];
        }
        if ($sale->tax > 0) {
            $charges[] = [($sale->tax_name ?: 'Pajak') . ' ' . $pct($sale->tax_rate), self::money($sale->tax)];
        }
        if (!$sale->tax_included) {
            array_push($rows, ...$charges);
        }
        $rows[] = ['TOTAL', self::money($sale->total)];
        if ($sale->tax_included) {
            foreach ($charges as [$label, $amount]) {
                $rows[] = ['Termasuk ' . $label, $amount];
            }
        }
        return $rows;
    }

    /** ESC/POS bytes of a sale: reset, the lines, feed, cut (printers without a cutter ignore it). */
    public static function escpos(Sale $sale): string
    {
        return self::bytes(self::lines($sale));
    }

    /** ESC/POS bytes for any lines of text. */
    public static function bytes(array $lines): string
    {
        $text = implode("\n", $lines) . "\n\n\n";
        // Thermal printers expect a single-byte code page; drop what they cannot print.
        $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text) ?: $text;
        return "\x1B\x40" . $text . "\x1D\x56\x41\x03";
    }

    /** A test slip: the ruler shows whether the paper width setting matches the printer. */
    public static function testLines(): array
    {
        $w = self::width();
        $center = fn (string $t) => str_pad(mb_substr($t, 0, $w), $w, ' ', STR_PAD_BOTH);
        $ruler = substr(str_repeat('1234567890', 5), 0, $w);
        return [
            $center(mb_strtoupper((string) Setting::get('business_name'))),
            $center('TES PRINTER'),
            str_repeat('=', $w),
            $ruler,
            'Kiri' . str_repeat(' ', $w - 9) . 'Kanan',
            'Total' . str_pad(self::money(123456), $w - 5, ' ', STR_PAD_LEFT),
            'Huruf: AaBbCc 0123456789 Rp-.,',
            str_repeat('=', $w),
            $center('Kertas ' . ($w === 48 ? '80' : '58') . ' mm (' . $w . ' huruf)'),
            $center('Garis = harus pas satu baris'),
            $center(now()->format('d/m/Y H:i')),
        ];
    }

    private static function qty(float $q): string
    {
        return rtrim(rtrim(number_format($q, 3, ',', ''), '0'), ',');
    }
}
