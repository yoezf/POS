<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KitchenTicket extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['outlet_id', 'sale_id', 'label', 'items', 'ready_at', 'ready_by'];

    protected function casts(): array
    {
        return ['items' => 'array', 'ready_at' => 'datetime'];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }
}
