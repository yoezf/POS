<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A cashier's shift at one outlet: opening cash in, counted cash out. */
class Shift extends Model
{
    public $timestamps = false;

    protected $fillable = ['outlet_id', 'user_id', 'opening_cash', 'opened_at', 'closed_at', 'expected_cash', 'counted_cash', 'note'];

    protected function casts(): array
    {
        return [
            'opening_cash' => 'float', 'expected_cash' => 'float', 'counted_cash' => 'float',
            'opened_at' => 'datetime', 'closed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** Counted minus expected: negative is cash missing from the drawer. Null while open. */
    public function difference(): ?float
    {
        return $this->counted_cash === null ? null : round($this->counted_cash - $this->expected_cash, 2);
    }
}
