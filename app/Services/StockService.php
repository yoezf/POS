<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only way stock changes. Each change locks the stock row, updates it and writes a
 * kartu stok line with the balance after it, so the ledger always adds up to the stock.
 */
class StockService
{
    /** Add (+) or remove (-) $qty of $product (in its own unit) at an outlet. */
    public function move(int $outletId, Product $product, float $qty, string $type, ?string $reference = null, ?string $note = null): ?StockMovement
    {
        if (!array_key_exists($type, StockMovement::TYPES)) {
            throw new InvalidArgumentException("Jenis pergerakan stok tidak dikenal: {$type}");
        }
        if (!$product->track_stock || round($qty, 4) == 0.0) {
            return null;
        }

        return DB::transaction(function () use ($outletId, $product, $qty, $type, $reference, $note) {
            $row = Stock::where(['outlet_id' => $outletId, 'product_id' => $product->id])->lockForUpdate()->first();
            if (!$row) {
                Stock::insert(['outlet_id' => $outletId, 'product_id' => $product->id, 'qty' => 0, 'created_at' => now(), 'updated_at' => now()]);
                $row = Stock::where(['outlet_id' => $outletId, 'product_id' => $product->id])->lockForUpdate()->first();
            }
            $balance = round($row->qty + $qty, 4);
            Stock::where(['outlet_id' => $outletId, 'product_id' => $product->id])->update(['qty' => $balance, 'updated_at' => now()]);

            return StockMovement::create([
                'outlet_id' => $outletId, 'product_id' => $product->id, 'qty' => round($qty, 4), 'balance' => $balance,
                'type' => $type, 'reference' => $reference, 'note' => $note, 'user_id' => Auth::id(),
            ]);
        });
    }

    /** Set the stock to exactly $qty (opening stock, a count): writes the difference. */
    public function setTo(int $outletId, Product $product, float $qty, string $type, ?string $reference = null, ?string $note = null): ?StockMovement
    {
        return DB::transaction(function () use ($outletId, $product, $qty, $type, $reference, $note) {
            $now = (float) (Stock::where(['outlet_id' => $outletId, 'product_id' => $product->id])->lockForUpdate()->value('qty') ?? 0);
            return $this->move($outletId, $product, $qty - $now, $type, $reference, $note);
        });
    }

    /**
     * What selling (or voiding, with a negative $qty) $qty of $product takes out of stock:
     * its recipe's bahan when it has a recipe, else the product itself. Returns [product_id => qty used].
     */
    public function usage(Product $product, float $qty, int $depth = 0): array
    {
        $product->loadMissing('recipeItems.ingredient.unit', 'recipeItems.unit', 'recipeItems.ingredient.recipeItems');
        if ($product->recipeItems->isEmpty() || $depth >= Product::MAX_DEPTH) {
            return $product->track_stock ? [$product->id => $qty] : [];
        }
        $used = [];
        foreach ($product->recipeItems as $item) {
            foreach ($this->usage($item->ingredient, $qty * $item->qtyInIngredientUnit(), $depth + 1) as $id => $q) {
                $used[$id] = ($used[$id] ?? 0) + $q;
            }
        }
        return $used;
    }

    /** Take what $qty of $product uses out of an outlet's stock (a sale); negative $qty puts it back (a void). */
    public function consume(int $outletId, Product $product, float $qty, string $reference, string $type = 'sale'): void
    {
        DB::transaction(function () use ($outletId, $product, $qty, $reference, $type) {
            $products = Product::whereIn('id', array_keys($usage = $this->usage($product, $qty)))->get()->keyBy('id');
            foreach ($usage as $id => $q) {
                $this->move($outletId, $products[$id], -$q, $type, $reference, $id === $product->id ? null : $product->name);
            }
        });
    }
}
