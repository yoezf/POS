<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockCountItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['stock_count_id', 'product_id', 'system_qty', 'counted_qty', 'cost'];

    protected function casts(): array
    {
        return ['system_qty' => 'float', 'counted_qty' => 'float', 'cost' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Counted minus system: negative is stock missing. */
    public function difference(): float
    {
        return round($this->counted_qty - $this->system_qty, 4);
    }
}
