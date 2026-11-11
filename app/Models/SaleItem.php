<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One sold line. A topping line has parent_id = its menu line; its qty is the total (2 cups x 1 keju = 2). */
class SaleItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['sale_id', 'product_id', 'parent_id', 'refund_item_id', 'name', 'qty', 'price', 'cost', 'total', 'note'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'price' => 'float', 'cost' => 'float', 'total' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function toppings(): HasMany
    {
        return $this->hasMany(SaleItem::class, 'parent_id')->orderBy('id');
    }
}
