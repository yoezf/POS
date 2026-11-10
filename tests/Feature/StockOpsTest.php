<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockOpsService;
use App\Services\StockService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StockOpsTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $a;
    private Outlet $b;
    private User $gudangA;
    private User $staffB;
    private StockOpsService $ops;
    private Product $gula;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        $this->a = Outlet::create(['name' => 'Gudang Pusat']);
        $this->b = Outlet::create(['name' => 'Outlet Dago']);
        $this->gudangA = User::factory()->create(['outlet_id' => $this->a->id]);
        $this->gudangA->assignRole('Gudang');
        $this->staffB = User::factory()->create(['outlet_id' => $this->b->id]);
        $this->staffB->assignRole('Gudang');
        $this->ops = app(StockOpsService::class);
        $this->gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $this->unit('Kg'), 'cost' => 14000]);
    }

    private function unit(string $n): int
    {
        return Unit::where('name', $n)->value('id');
    }

    private function qty(Outlet $o, Product $p): float
    {
        return (float) Stock::where(['outlet_id' => $o->id, 'product_id' => $p->id])->value('qty');
    }

    public function test_purchase_in_grams_adds_kg_stock_and_sets_the_cost(): void
    {
        $supplier = Supplier::create(['name' => 'Toko Sumber Rejeki']);
        $p = $this->ops->purchase($this->gudangA, $this->a->id, $supplier->id, '2026-11-11', null, [
            ['product_id' => $this->gula->id, 'qty' => 5000, 'unit_id' => $this->unit('Gram'), 'price' => 16], // Rp16/gram = Rp16.000/kg
        ]);

        $this->assertStringStartsWith('PB-', $p->number);
        $this->assertEqualsWithDelta(80000, $p->total, 0.01);
        $this->assertEqualsWithDelta(5, $this->qty($this->a, $this->gula), 1e-6);
        $this->assertEqualsWithDelta(16000, $this->gula->fresh()->cost, 0.01);
        $this->assertSame('Toko Sumber Rejeki', StockMovement::where('type', 'purchase')->value('note'));

        $this->ops->voidPurchase($p, $this->gudangA, 'salah input');
        $this->assertEqualsWithDelta(0, $this->qty($this->a, $this->gula), 1e-6);
        $this->assertSame('void', $p->fresh()->status);
    }

    public function test_transfer_sent_then_received_with_a_shortfall(): void
    {
        app(StockService::class)->setTo($this->a->id, $this->gula, 10, 'opening');
        $t = $this->ops->sendTransfer($this->gudangA, $this->a->id, $this->b->id, null, [['product_id' => $this->gula->id, 'qty' => 4]]);
        $this->assertEqualsWithDelta(6, $this->qty($this->a, $this->gula), 1e-6);
        $this->assertEqualsWithDelta(0, $this->qty($this->b, $this->gula), 1e-6, 'Not there until received.');

        // Only the receiving outlet can receive.
        try {
            $this->ops->receiveTransfer($t, $this->gudangA, []);
            $this->fail('The sender should not receive.');
        } catch (ValidationException $e) {
            $this->assertSame('sent', $t->fresh()->status);
        }

        $this->ops->receiveTransfer($t, $this->staffB, [$t->items[0]->id => 3.5]);
        $this->assertEqualsWithDelta(3.5, $this->qty($this->b, $this->gula), 1e-6);
        $this->assertSame('received', $t->fresh()->status);
        $this->assertEqualsWithDelta(3.5, $t->fresh()->items[0]->qty_received, 1e-6);
    }

    public function test_cancelled_transfer_returns_the_stock(): void
    {
        app(StockService::class)->setTo($this->a->id, $this->gula, 10, 'opening');
        $t = $this->ops->sendTransfer($this->gudangA, $this->a->id, $this->b->id, null, [['product_id' => $this->gula->id, 'qty' => 4]]);
        $this->ops->cancelTransfer($t, $this->gudangA);
        $this->assertEqualsWithDelta(10, $this->qty($this->a, $this->gula), 1e-6);

        $this->expectException(ValidationException::class);
        $this->ops->sendTransfer($this->gudangA, $this->a->id, $this->a->id, null, [['product_id' => $this->gula->id, 'qty' => 1]]);
    }

    public function test_blind_count_sets_stock_and_values_the_difference(): void
    {
        app(StockService::class)->setTo($this->a->id, $this->gula, 10, 'opening');
        $cup = Product::create(['name' => 'Cup', 'type' => 'bahan', 'unit_id' => $this->unit('Pcs'), 'cost' => 500]);
        app(StockService::class)->setTo($this->a->id, $cup, 100, 'opening');

        $count = $this->ops->postCount($this->gudangA, $this->a->id, [$this->gula->id => 9.5, $cup->id => 103, 999 => null], 'akhir bulan');

        $this->assertStringStartsWith('HS-', $count->number);
        $this->assertEqualsWithDelta(9.5, $this->qty($this->a, $this->gula), 1e-6);
        $this->assertEqualsWithDelta(103, $this->qty($this->a, $cup), 1e-6);
        // -0.5 kg x 14000 + 3 x 500 = -7000 + 1500
        $this->assertEqualsWithDelta(-5500, $count->value_difference, 0.01);
        $this->assertEqualsWithDelta(-0.5, $count->items->firstWhere('product_id', $this->gula->id)->difference(), 1e-6);
    }

    public function test_waste_of_a_menu_takes_its_bahan(): void
    {
        app(StockService::class)->setTo($this->a->id, $this->gula, 1, 'opening');
        $esTeh = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => $this->unit('Cup'), 'price' => 8000, 'track_stock' => false]);
        RecipeItem::create(['product_id' => $esTeh->id, 'ingredient_id' => $this->gula->id, 'qty' => 20, 'unit_id' => $this->unit('Gram')]);

        $w = $this->ops->waste($this->gudangA, $this->a->id, $esTeh->id, 2, null, 'tumpah', 'jatuh saat diantar');
        $this->assertEqualsWithDelta(1 - 0.04, $this->qty($this->a, $this->gula), 1e-6);
        $this->assertEqualsWithDelta(2 * 0.02 * 14000, $w->value, 0.01);

        $w2 = $this->ops->waste($this->gudangA, $this->a->id, $this->gula->id, 100, $this->unit('Gram'), 'basi', null);
        $this->assertEqualsWithDelta(0.1, $w2->qty, 1e-6);
        $this->assertEqualsWithDelta(1 - 0.14, $this->qty($this->a, $this->gula), 1e-6);
    }

    public function test_staff_cannot_work_on_another_outlet(): void
    {
        $this->expectException(ValidationException::class);
        $this->ops->purchase($this->staffB, $this->a->id, null, '2026-11-11', null, [['product_id' => $this->gula->id, 'qty' => 1, 'unit_id' => $this->unit('Kg'), 'price' => 1]]);
    }
}
