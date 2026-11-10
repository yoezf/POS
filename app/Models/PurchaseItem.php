<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['purchase_id', 'product_id', 'qty', 'unit_id', 'qty_stock', 'price', 'total'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'qty_stock' => 'float', 'price' => 'float', 'total' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }
}
