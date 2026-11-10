<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of a recipe: one unit of product_id uses qty (in unit_id) of ingredient_id. */
class RecipeItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['product_id', 'ingredient_id', 'qty', 'unit_id'];

    protected function casts(): array
    {
        return ['qty' => 'float'];
    }

    public function ingredient(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ingredient_id');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** The qty in the ingredient's own unit (250 Gram of a Kg ingredient -> 0.25). */
    public function qtyInIngredientUnit(): float
    {
        return $this->unit->convert($this->qty, $this->ingredient->unit);
    }
}
