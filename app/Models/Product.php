<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    public const TYPES = ['menu' => 'Menu', 'topping' => 'Topping', 'bahan' => 'Bahan'];

    /** Deepest recipe nesting followed (a sauce inside a menu inside...); also stops a loop. */
    public const MAX_DEPTH = 5;

    protected $fillable = ['name', 'sku', 'barcode', 'image', 'type', 'category_id', 'unit_id', 'price', 'cost', 'track_stock', 'to_kitchen', 'min_stock', 'is_active'];

    // Same defaults as the table, so a product just created already knows it is tracked and active.
    protected $attributes = ['type' => 'menu', 'price' => 0, 'cost' => 0, 'track_stock' => true, 'to_kitchen' => true, 'min_stock' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['price' => 'float', 'cost' => 'float', 'min_stock' => 'float', 'track_stock' => 'boolean', 'to_kitchen' => 'boolean', 'is_active' => 'boolean'];
    }

    /** Relative, so it works on whatever address the app is opened from (laptop, phone on WiFi, the real domain). */
    public function imageUrl(): ?string
    {
        return $this->image ? \App\Support\Tenancy::mediaUrl($this->image) : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    /** Toppings this menu offers at the POS. */
    public function toppings(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_toppings', 'product_id', 'topping_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function isSold(): bool
    {
        return $this->type !== 'bahan';
    }

    /**
     * Cost of one unit (HPP): from the recipe when there is one, else the cost typed in.
     */
    public function unitCost(int $depth = 0): float
    {
        $this->loadMissing('recipeItems.ingredient.unit', 'recipeItems.unit');
        if ($this->recipeItems->isEmpty() || $depth >= self::MAX_DEPTH) {
            return (float) $this->cost;
        }
        return round($this->recipeItems->sum(
            fn (RecipeItem $item) => $item->qtyInIngredientUnit() * $item->ingredient->unitCost($depth + 1)
        ), 2);
    }

    /** Would $ingredientId (directly or through its own recipe) contain this product? Prevents loops. */
    public function wouldLoopWith(int $ingredientId, int $depth = 0): bool
    {
        if ($ingredientId === $this->id) {
            return true;
        }
        if ($depth >= self::MAX_DEPTH) {
            return true;
        }
        $children = RecipeItem::where('product_id', $ingredientId)->pluck('ingredient_id');
        return $children->contains(fn ($child) => $this->wouldLoopWith((int) $child, $depth + 1));
    }
}
