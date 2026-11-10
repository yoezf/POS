<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Unit conversion, nested recipes, HPP and the stock ledger. */
class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->outlet = Outlet::create(['name' => 'Outlet Utama']);
        $this->stock = new StockService();
    }

    private function unit(string $name): Unit
    {
        return Unit::where('name', $name)->firstOrFail();
    }

    private function product(string $name, string $type, string $unit, array $attrs = []): Product
    {
        return Product::create(['name' => $name, 'type' => $type, 'unit_id' => $this->unit($unit)->id] + $attrs);
    }

    private function qty(Product $p): float
    {
        return (float) Stock::where(['outlet_id' => $this->outlet->id, 'product_id' => $p->id])->value('qty');
    }

    public function test_units_convert_within_a_family_only(): void
    {
        $this->assertEqualsWithDelta(0.25, $this->unit('Gram')->convert(250, $this->unit('Kg')), 1e-9);
        $this->assertEqualsWithDelta(1500, $this->unit('Liter')->convert(1.5, $this->unit('ML')), 1e-9);
        $this->expectException(\InvalidArgumentException::class);
        $this->unit('Gram')->convert(1, $this->unit('Liter'));
    }

    public function test_selling_a_menu_with_a_nested_recipe_takes_the_bahan_and_writes_the_ledger(): void
    {
        $daun = $this->product('Daun teh', 'bahan', 'Kg', ['cost' => 80000]);
        $gula = $this->product('Gula', 'bahan', 'Kg', ['cost' => 15000]);
        $cup = $this->product('Cup 16oz', 'bahan', 'Pcs', ['cost' => 500]);
        // Teh cair: a batch made in the kitchen, not counted itself (its bahan are).
        $tehCair = $this->product('Teh cair', 'bahan', 'Liter', ['track_stock' => false]);
        RecipeItem::create(['product_id' => $tehCair->id, 'ingredient_id' => $daun->id, 'qty' => 20, 'unit_id' => $this->unit('Gram')->id]);
        RecipeItem::create(['product_id' => $tehCair->id, 'ingredient_id' => $gula->id, 'qty' => 100, 'unit_id' => $this->unit('Gram')->id]);
        $esTeh = $this->product('Es Teh', 'menu', 'Cup', ['price' => 8000, 'track_stock' => false]);
        RecipeItem::create(['product_id' => $esTeh->id, 'ingredient_id' => $tehCair->id, 'qty' => 200, 'unit_id' => $this->unit('ML')->id]);
        RecipeItem::create(['product_id' => $esTeh->id, 'ingredient_id' => $cup->id, 'qty' => 1, 'unit_id' => $this->unit('Pcs')->id]);

        foreach ([$daun, $gula, $cup] as $p) {
            $this->stock->setTo($this->outlet->id, $p, 10, 'opening');
        }

        $this->stock->consume($this->outlet->id, $esTeh->fresh(), 3, 'INV-1');

        // 3 cups x 0.2 L x 20 g/L = 12 g daun, x 100 g/L = 60 g gula, 3 cups.
        $this->assertEqualsWithDelta(10 - 0.012, $this->qty($daun), 1e-6);
        $this->assertEqualsWithDelta(10 - 0.06, $this->qty($gula), 1e-6);
        $this->assertEqualsWithDelta(7, $this->qty($cup), 1e-6);
        $this->assertNull(Stock::where('product_id', $tehCair->id)->first());

        // HPP of one Es Teh: 0.2 L x (0.02 x 80000 + 0.1 x 15000) + 500 = 0.2 x 3100 + 500 = 1120.
        $this->assertEqualsWithDelta(1120, $esTeh->fresh()->unitCost(), 0.01);

        // Every product's ledger adds up to its stock.
        foreach ([$daun, $gula, $cup] as $p) {
            $sum = StockMovement::where(['outlet_id' => $this->outlet->id, 'product_id' => $p->id])->sum('qty');
            $last = StockMovement::where(['outlet_id' => $this->outlet->id, 'product_id' => $p->id])->latest('id')->value('balance');
            $this->assertEqualsWithDelta($this->qty($p), (float) $sum, 1e-6);
            $this->assertEqualsWithDelta($this->qty($p), (float) $last, 1e-6);
        }

        // A void puts it all back.
        $this->stock->consume($this->outlet->id, $esTeh->fresh(), -3, 'INV-1', 'void');
        $this->assertEqualsWithDelta(10, $this->qty($daun), 1e-6);
        $this->assertEqualsWithDelta(10, $this->qty($cup), 1e-6);
    }

    public function test_a_menu_without_recipe_tracks_itself_and_untracked_items_are_left_alone(): void
    {
        $kerupuk = $this->product('Kerupuk', 'menu', 'Pcs', ['price' => 2000]);
        $jasa = $this->product('Ongkos antar', 'menu', 'Pcs', ['price' => 5000, 'track_stock' => false]);

        $this->stock->setTo($this->outlet->id, $kerupuk, 20, 'opening');
        $this->stock->consume($this->outlet->id, $kerupuk, 2, 'INV-2');
        $this->stock->consume($this->outlet->id, $jasa, 1, 'INV-2');

        $this->assertEqualsWithDelta(18, $this->qty($kerupuk), 1e-6);
        $this->assertSame(0, StockMovement::where('product_id', $jasa->id)->count());
    }

    public function test_set_to_writes_only_the_difference(): void
    {
        $gula = $this->product('Gula', 'bahan', 'Kg');
        $this->stock->setTo($this->outlet->id, $gula, 5, 'opening');
        $m = $this->stock->setTo($this->outlet->id, $gula, 4.5, 'count', 'HS-1');

        $this->assertEqualsWithDelta(-0.5, $m->qty, 1e-6);
        $this->assertEqualsWithDelta(4.5, $m->balance, 1e-6);
        $this->assertNull($this->stock->setTo($this->outlet->id, $gula, 4.5, 'count'));
    }

    public function test_a_recipe_cannot_contain_itself(): void
    {
        $a = $this->product('Saus A', 'bahan', 'Kg', ['track_stock' => false]);
        $b = $this->product('Saus B', 'bahan', 'Kg', ['track_stock' => false]);
        RecipeItem::create(['product_id' => $a->id, 'ingredient_id' => $b->id, 'qty' => 1, 'unit_id' => $this->unit('Kg')->id]);

        $this->assertTrue($b->wouldLoopWith($a->id));
        $this->assertTrue($a->wouldLoopWith($a->id));
        $this->assertFalse($a->wouldLoopWith($this->product('Garam', 'bahan', 'Kg')->id));
    }
}
