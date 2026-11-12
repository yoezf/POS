<?php

namespace App\Support;

use App\Models\Outlet;

/**
 * Service charge and tax (PB1/PBJT) of one sale, in whole rupiah. The kasir ticks each one per sale (unticked by default). resources/js/pos.js has the same
 * math for the preview; the server's result is what gets saved.
 *
 * Added on top:  service = base x s%;  tax = (base + service) x t%;  total = base + service + tax.
 * Included:      total = base; the tax and service inside it are worked back out of it.
 */
class Charges
{
    /** @return array{service_rate: float, service: float, tax_rate: float, tax: float, tax_included: bool, total: float} */
    public static function for(Outlet $outlet, float $base, bool $takeaway = false, ?bool $service = null, ?bool $tax = null): array
    {
        if (!Plan::has('tax')) {
            return self::compute($base, 0, 0, false); // the package has no tax & service
        }
        // $service / $tax: what the cashier ticked. null (an older screen, the demo) = the outlet's way: service unless takeaway, tax always.
        $serviceOn = $service ?? !$takeaway;
        $taxOn = $tax ?? true;
        return self::compute($base, $serviceOn ? (float) $outlet->service_rate : 0.0, $taxOn ? (float) $outlet->tax_rate : 0.0, (bool) $outlet->prices_include_tax);
    }

    public static function compute(float $base, float $serviceRate, float $taxRate, bool $included): array
    {
        $base = round($base, 2);
        if ($included) {
            $tax = round($base * $taxRate / (100 + $taxRate));
            $service = round(($base - $tax) * $serviceRate / (100 + $serviceRate));
            $total = $base;
        } else {
            $service = round($base * $serviceRate / 100);
            $tax = round(($base + $service) * $taxRate / 100);
            $total = round($base + $service + $tax, 2);
        }
        return ['service_rate' => $serviceRate, 'service' => $service, 'tax_rate' => $taxRate, 'tax' => $tax, 'tax_included' => $included, 'total' => $total];
    }
}
