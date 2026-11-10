<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use App\Services\StockService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SaleServiceTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private SaleService $sales;
    private Product $esTeh;
    private Product $keju;
    private Product $gula;
    private Product $kejuBahan;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['payment_methods' => ['cash', 'qris']]);
        $this->outlet = Outlet::create(['name' => 'Outlet Dago']);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->sales = app(SaleService::class);

        $kg = Unit::where('name', 'Kg')->value('id');
        $gram = Unit::where('name', 'Gram')->value('id');
        $pcs = Unit::where('name', 'Pcs')->value('id');
        $this->gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $kg, 'cost' => 15000]);
        $this->kejuBahan = Product::create(['name' => 'Keju blok', 'type' => 'bahan', 'unit_id' => $kg, 'cost' => 100000]);
        $this->esTeh = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => $pcs, 'price' => 8000, 'track_stock' => false]);
        $this->keju = Product::create(['name' => '+ Keju', 'type' => 'topping', 'unit_id' => $pcs, 'price' => 4000, 'track_stock' => false]);
        RecipeItem::create(['product_id' => $this->esTeh->id, 'ingredient_id' => $this->gula->id, 'qty' => 20, 'unit_id' => $gram]);
        RecipeItem::create(['product_id' => $this->keju->id, 'ingredient_id' => $this->kejuBahan->id, 'qty' => 15, 'unit_id' => $gram]);
        $this->esTeh->toppings()->attach($this->keju->id);

        $stock = app(StockService::class);
        $stock->setTo($this->outlet->id, $this->gula, 10, 'opening');
        $stock->setTo($this->outlet->id, $this->kejuBahan, 2, 'opening');
    }

    private function stockOf(Product $p): float
    {
        return (float) Stock::where(['outlet_id' => $this->outlet->id, 'product_id' => $p->id])->value('qty');
    }

    private function cart(array $extra = []): array
    {
        return array_merge([
            'items' => [['product_id' => $this->esTeh->id, 'qty' => 2, 'note' => 'es sedikit', 'toppings' => [['product_id' => $this->keju->id, 'qty' => 1]]]],
            'payments' => [['method' => 'cash', 'amount' => 50000]],
        ], $extra);
    }

    public function test_no_sale_without_an_open_shift(): void
    {
        $this->expectException(ValidationException::class);
        $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart());
    }

    public function test_checkout_prices_from_the_database_takes_stock_and_gives_change(): void
    {
        $shift = $this->sales->openShift($this->kasir, $this->outlet->id, 100000);
        $sale = $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart([
            'items' => [['product_id' => $this->esTeh->id, 'qty' => 2, 'price' => 1, 'note' => 'es sedikit', 'toppings' => [['product_id' => $this->keju->id, 'qty' => 1]]]],
        ]));

        // 2 x 8000 + 2 x 4000 = 24000, whatever price the screen sent.
        $this->assertSame('paid', $sale->status);
        $this->assertEqualsWithDelta(24000, $sale->total, 0.01);
        $this->assertEqualsWithDelta(26000, $sale->change, 0.01);
        $this->assertSame([['cash', 24000.0]], $sale->payments->map(fn ($p) => [$p->method, $p->amount])->all());
        $this->assertStringStartsWith('INV-', $sale->number);
        $menu = $sale->items->firstWhere('parent_id', null);
        $this->assertSame('es sedikit', $menu->note);
        $this->assertEqualsWithDelta(2, $sale->items->firstWhere('parent_id', $menu->id)->qty, 1e-6);

        // Stock: 2 x 20 g gula, 2 x 15 g keju.
        $this->assertEqualsWithDelta(10 - 0.04, $this->stockOf($this->gula), 1e-6);
        $this->assertEqualsWithDelta(2 - 0.03, $this->stockOf($this->kejuBahan), 1e-6);

        $summary = $this->sales->shiftSummary($shift);
        $this->assertEqualsWithDelta(124000, $summary['expected_cash'], 0.01);
    }

    public function test_same_sale_sent_twice_is_saved_once(): void
    {
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);
        $uuid = (string) Str::uuid();
        $a = $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart(['client_uuid' => $uuid]));
        $b = $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart(['client_uuid' => $uuid]));

        $this->assertSame($a->id, $b->id);
        $this->assertSame(1, Sale::count());
        $this->assertEqualsWithDelta(10 - 0.04, $this->stockOf($this->gula), 1e-6);
    }

    public function test_split_payment_and_change_only_from_cash(): void
    {
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);
        $sale = $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart([
            'payments' => [['method' => 'qris', 'amount' => 20000], ['method' => 'cash', 'amount' => 10000]],
        ]));
        $this->assertEqualsWithDelta(6000, $sale->change, 0.01);
        $this->assertEqualsWithDelta(4000, $sale->payments->firstWhere('method', 'cash')->amount, 0.01);

        $this->expectException(ValidationException::class);
        $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart(['payments' => [['method' => 'qris', 'amount' => 30000]]]));
    }

    public function test_rules_that_refuse_a_sale(): void
    {
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);
        $refused = function (array $cart) {
            try {
                $this->sales->checkout($this->kasir, $this->outlet->id, $cart);
                $this->fail('Should have been refused: ' . json_encode($cart));
            } catch (ValidationException $e) {
                $this->assertTrue(true);
            }
        };
        $refused($this->cart(['discount' => 1000]));                                   // cashier has no discount permission
        $refused($this->cart(['payments' => [['method' => 'cash', 'amount' => 1000]]])); // too little
        $refused($this->cart(['payments' => [['method' => 'gopay', 'amount' => 30000]]])); // method not offered
        $refused(['items' => [['product_id' => $this->gula->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 99999]]]); // bahan not sold
        $other = Product::create(['name' => '+ Boba', 'type' => 'topping', 'unit_id' => 1, 'price' => 3000]);
        $refused(['items' => [['product_id' => $this->esTeh->id, 'qty' => 1, 'toppings' => [['product_id' => $other->id, 'qty' => 1]]]], 'payments' => [['method' => 'cash', 'amount' => 99999]]]);
        $refused(['items' => [], 'payments' => [['method' => 'cash', 'amount' => 1]]]);
        $this->assertSame(0, Sale::count());
    }

    public function test_discount_with_permission(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->sales->openShift($admin, $this->outlet->id, 0);
        $sale = $this->sales->checkout($admin, $this->outlet->id, $this->cart(['discount' => 4000]));
        $this->assertEqualsWithDelta(20000, $sale->total, 0.01);
    }

    public function test_open_bill_then_pay_it(): void
    {
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);
        $bill = $this->sales->saveOpenBill($this->kasir, $this->outlet->id, ['label' => 'Meja 3', 'items' => $this->cart()['items']]);
        $this->assertSame('open', $bill->status);
        $this->assertEqualsWithDelta(10, $this->stockOf($this->gula), 1e-6, 'An open bill takes no stock yet.');

        $paid = $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart(['sale_id' => $bill->id]));
        $this->assertSame($bill->id, $paid->id);
        $this->assertSame('paid', $paid->status);
        $this->assertSame(2, $paid->items->count());
        $this->assertEqualsWithDelta(10 - 0.04, $this->stockOf($this->gula), 1e-6);
    }

    public function test_void_puts_stock_back_and_leaves_the_shift_cash(): void
    {
        $shift = $this->sales->openShift($this->kasir, $this->outlet->id, 50000);
        $sale = $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart());
        $this->sales->void($sale, $this->kasir, 'salah input');

        $this->assertSame('void', $sale->fresh()->status);
        $this->assertEqualsWithDelta(10, $this->stockOf($this->gula), 1e-6);
        $this->assertEqualsWithDelta(2, $this->stockOf($this->kejuBahan), 1e-6);
        $this->assertEqualsWithDelta(50000, $this->sales->shiftSummary($shift)['expected_cash'], 0.01);
    }

    public function test_close_shift_with_a_difference_and_open_bills_block_closing(): void
    {
        $shift = $this->sales->openShift($this->kasir, $this->outlet->id, 100000);
        $this->assertSame($shift->id, $this->sales->openShift($this->kasir, $this->outlet->id, 5)->id, 'A second open returns the same shift.');
        $this->sales->checkout($this->kasir, $this->outlet->id, $this->cart());
        $bill = $this->sales->saveOpenBill($this->kasir, $this->outlet->id, ['label' => 'Meja 1', 'items' => $this->cart()['items']]);

        try {
            $this->sales->closeShift($shift, 123000, null);
            $this->fail('An open bill should block closing.');
        } catch (ValidationException $e) {
            $this->assertTrue($shift->fresh()->isOpen());
        }

        $this->sales->deleteOpenBill($bill);
        $closed = $this->sales->closeShift($shift->fresh(), 123000, 'kurang seribu');
        $this->assertEqualsWithDelta(124000, $closed->expected_cash, 0.01);
        $this->assertEqualsWithDelta(-1000, $closed->difference(), 0.01);
    }
}
