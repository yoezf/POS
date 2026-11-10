<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/** A unit and how it converts: 1 Gram = 0.001 Kg (base Kg). A base unit converts only to its own family. */
class Unit extends Model
{
    protected $fillable = ['name', 'base_id', 'factor'];

    protected function casts(): array
    {
        return ['factor' => 'float'];
    }

    public function base(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'base_id');
    }

    /** The base unit's id of this unit's family (itself when it is a base). */
    public function familyId(): int
    {
        return $this->base_id ?: $this->id;
    }

    public function factorToBase(): float
    {
        return $this->base_id ? $this->factor : 1.0;
    }

    public function canConvertTo(Unit $to): bool
    {
        return $this->familyId() === $to->familyId();
    }

    /** $qty in this unit expressed in $to (e.g. 250 Gram -> 0.25 Kg). */
    public function convert(float $qty, Unit $to): float
    {
        if ($this->id === $to->id) {
            return $qty;
        }
        if (!$this->canConvertTo($to)) {
            throw new InvalidArgumentException("Satuan {$this->name} tidak bisa diubah ke {$to->name}.");
        }
        return $qty * $this->factorToBase() / $to->factorToBase();
    }
}
