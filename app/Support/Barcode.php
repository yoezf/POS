<?php

namespace App\Support;

use App\Models\Product;

/** Product barcodes: making an in-store code for a product that has none, and the EAN-13 check digit. */
class Barcode
{
    /** The 13th digit of an EAN-13, from the first twelve. */
    public static function ean13Check(string $twelve): int
    {
        $sum = 0;
        foreach (str_split($twelve) as $i => $d) {
            $sum += (int) $d * ($i % 2 === 0 ? 1 : 3);
        }
        return (10 - $sum % 10) % 10;
    }

    public static function validEan13(string $code): bool
    {
        return (bool) preg_match('/^\d{13}$/', $code) && self::ean13Check(substr($code, 0, 12)) === (int) $code[12];
    }

    /**
     * A new EAN-13 for in-store use: "2" opens the range GS1 reserves for a shop's own labels, so it never
     * collides with a manufacturer's code. Not used by any product yet.
     */
    public static function generate(): string
    {
        do {
            $body = '2' . str_pad((string) random_int(0, 99999999999), 11, '0', STR_PAD_LEFT);
            $code = $body . self::ean13Check($body);
        } while (Product::where('barcode', $code)->exists());
        return $code;
    }
}
