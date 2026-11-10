<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stock of one product at one outlet. Changed only through App\Services\StockService. */
class Stock extends Model
{
    public $incrementing = false;
    protected $primaryKey = null;
    protected $fillable = ['outlet_id', 'product_id', 'qty'];

    protected function casts(): array
    {
        return ['qty' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
