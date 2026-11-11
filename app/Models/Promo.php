<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** A discount the owner prepared: the cashier taps it, the server checks it and does the math. */
class Promo extends Model
{
    protected $fillable = ['name', 'type', 'value', 'min_spend', 'max_discount', 'code', 'starts_on', 'ends_on', 'days', 'time_from', 'time_to', 'outlet_id', 'is_active'];

    protected function casts(): array
    {
        return [
            'value' => 'float', 'min_spend' => 'float', 'max_discount' => 'float', 'days' => 'array', 'is_active' => 'boolean',
            'starts_on' => 'date', 'ends_on' => 'date',
        ];
    }

    /** Why this promo cannot be used now (null = it can). */
    public function problem(float $subtotal, int $outletId, ?CarbonInterface $at = null): ?string
    {
        $at ??= now();
        if (!$this->is_active) {
            return 'Promo ini tidak aktif.';
        }
        if ($this->outlet_id && $this->outlet_id !== $outletId) {
            return 'Promo ini tidak berlaku di outlet ini.';
        }
        if (($this->starts_on && $at->lt($this->starts_on->copy()->startOfDay())) || ($this->ends_on && $at->gt($this->ends_on->copy()->endOfDay()))) {
            return 'Promo ini di luar masa berlaku.';
        }
        if ($this->days && !in_array($at->dayOfWeekIso, array_map('intval', $this->days), true)) {
            return 'Promo ini tidak berlaku hari ini.';
        }
        if ($this->time_from && $this->time_to) {
            $t = $at->format('H:i');
            $inside = $this->time_from <= $this->time_to ? ($t >= $this->time_from && $t <= $this->time_to) : ($t >= $this->time_from || $t <= $this->time_to);
            if (!$inside) {
                return "Promo ini hanya berlaku jam {$this->time_from}-{$this->time_to}.";
            }
        }
        if ($subtotal < $this->min_spend) {
            return 'Belanja minimal Rp' . number_format($this->min_spend, 0, ',', '.') . ' untuk promo ini.';
        }
        return null;
    }

    public function amountFor(float $subtotal): float
    {
        if ($this->type === 'percent') {
            $amount = round($subtotal * $this->value / 100, 2);
            return min($this->max_discount > 0 ? min($amount, $this->max_discount) : $amount, $subtotal);
        }
        return min($this->value, $subtotal);
    }

    /** What the kasir screen needs (it checks the schedule against the device clock; the server re-checks). */
    public function forPos(): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'type' => $this->type, 'value' => $this->value, 'min_spend' => $this->min_spend,
            'max_discount' => $this->max_discount, 'code' => $this->code ? mb_strtolower($this->code) : null,
            'starts_on' => $this->starts_on?->format('Y-m-d'), 'ends_on' => $this->ends_on?->format('Y-m-d'),
            'days' => $this->days, 'time_from' => $this->time_from, 'time_to' => $this->time_to,
        ];
    }

    /** One line the owner reads: "20% (maks Rp10.000) · min Rp50.000". */
    public function describe(): string
    {
        $rp = fn ($v) => 'Rp' . number_format($v, 0, ',', '.');
        $s = $this->type === 'percent' ? rtrim(rtrim(number_format($this->value, 2, ',', ''), '0'), ',') . '%' : $rp($this->value);
        if ($this->type === 'percent' && $this->max_discount > 0) {
            $s .= ' (maks ' . $rp($this->max_discount) . ')';
        }
        return $s . ($this->min_spend > 0 ? ' · min ' . $rp($this->min_spend) : '');
    }
}
