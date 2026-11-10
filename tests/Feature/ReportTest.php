<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockOpsService;
use App\Services\StockService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['payment_methods' => ['cash', 'qris'], 'setup_completed_at' => now()->toDateTimeString()]);
        $this->outlet = Outlet::create(['name' => 'Outlet Dago']);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');

        $kg = Unit::where('name', 'Kg')->value('id');
        $gram = Unit::where('name', 'Gram')->value('id');
        $pcs = Unit::where('name', 'Pcs')->value('id');
        $gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $kg, 'cost' => 15000]);
        $keju = Product::create(['name' => 'Keju blok', 'type' => 'bahan', 'unit_id' => $kg, 'cost' => 100000]);
        $esTeh = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => $pcs, 'price' => 8000, 'track_stock' => false]);
        $top = Product::create(['name' => '+ Keju', 'type' => 'topping', 'unit_id' => $pcs, 'price' => 4000, 'track_stock' => false]);
        RecipeItem::create(['product_id' => $esTeh->id, 'ingredient_id' => $gula->id, 'qty' => 20, 'unit_id' => $gram]);  // HPP 300
        RecipeItem::create(['product_id' => $top->id, 'ingredient_id' => $keju->id, 'qty' => 15, 'unit_id' => $gram]);    // HPP 1500
        $esTeh->toppings()->attach($top->id);
        $cup = Product::create(['name' => 'Cup', 'type' => 'bahan', 'unit_id' => $pcs, 'cost' => 1000]);

        $stock = app(StockService::class);
        $stock->setTo($this->outlet->id, $gula, 10, 'opening');
        $stock->setTo($this->outlet->id, $keju, 2, 'opening');
        $stock->setTo($this->outlet->id, $cup, 10, 'opening');

        $sales = app(SaleService::class);
        $sales->openShift($this->admin, $this->outlet->id, 0);
        $cart = fn (array $extra = []) => array_merge([
            'items' => [['product_id' => $esTeh->id, 'qty' => 2, 'toppings' => [['product_id' => $top->id, 'qty' => 1]]]],
            'payments' => [['method' => 'cash', 'amount' => 50000]],
        ], $extra); // 2 x (8000 + 4000) = 24000, HPP 2 x (300 + 1500) = 3600

        Carbon::setTestNow(now()->subDay());
        $sales->checkout($this->admin, $this->outlet->id, $cart()); // yesterday: outside today's range
        Carbon::setTestNow();

        $sales->checkout($this->admin, $this->outlet->id, $cart());
        $sales->checkout($this->admin, $this->outlet->id, $cart(['discount' => 4000, 'payments' => [['method' => 'qris', 'amount' => 20000]]]));
        $void = $sales->checkout($this->admin, $this->outlet->id, $cart());
        $sales->void($void, $this->admin, 'salah pesan');

        $ops = app(StockOpsService::class);
        $ops->waste($this->admin, $this->outlet->id, $gula->id, 0.1, $kg, 'tumpah', null); // 1500
        $ops->postCount($this->admin, $this->outlet->id, [$cup->id => 8], null);             // -2 x 1000
    }

    public function test_sales_summary_today(): void
    {
        $r = app(ReportService::class)->sales([$this->outlet->id], today(), today());
        $this->assertSame(2, $r['count']);
        $this->assertEqualsWithDelta(48000, $r['gross'], 0.01);
        $this->assertEqualsWithDelta(4000, $r['discount'], 0.01);
        $this->assertEqualsWithDelta(44000, $r['net'], 0.01);
        $this->assertEqualsWithDelta(22000, $r['average'], 0.01);
        $this->assertCount(1, $r['days']);
        $this->assertSame(['Tunai' => 24000.0, 'QRIS' => 20000.0], $r['methods']->pluck('amount', 'label')->all());
        $this->assertSame(1, $r['voidCount']);

        $twoDays = app(ReportService::class)->sales([$this->outlet->id], today()->subDay(), today());
        $this->assertSame(3, $twoDays['count']);
        $this->assertCount(2, $twoDays['days']);
    }

    public function test_best_sellers_and_profit(): void
    {
        $items = app(ReportService::class)->bestSellers([$this->outlet->id], today(), today());
        $this->assertSame(['Es Teh', '+ Keju'], $items->pluck('name')->all());
        $this->assertEqualsWithDelta(4, $items[0]->qty, 1e-6);
        $this->assertEqualsWithDelta(32000, $items[0]->revenue, 0.01);
        $this->assertEqualsWithDelta(1200, $items[0]->cost, 0.01);
        $this->assertTrue($items[1]->topping);

        $p = app(ReportService::class)->profit([$this->outlet->id], today(), today());
        $this->assertEqualsWithDelta(44000, $p['net'], 0.01);
        $this->assertEqualsWithDelta(7200, $p['hpp'], 0.01);
        $this->assertEqualsWithDelta(36800, $p['gross'], 0.01);
        $this->assertEqualsWithDelta(1500, $p['waste'], 0.01);
        $this->assertEqualsWithDelta(-2000, $p['countDiff'], 0.01);
        $this->assertEqualsWithDelta(33300, $p['profit'], 0.01);
    }

    public function test_pages_csv_and_permissions(): void
    {
        $this->actingAs($this->admin);
        $day = ['dari' => today()->format('Y-m-d'), 'sampai' => today()->format('Y-m-d')];
        $this->get(route('reports.sales', $day))->assertOk()->assertSee('Rp44.000');
        $this->get(route('reports.items'))->assertOk()->assertSee('Es Teh');
        $this->get(route('reports.profit', $day))->assertOk()->assertSee('Rp33.300');
        $this->get(route('dashboard'))->assertOk()->assertSee('Rp44.000');

        $csv = $this->get(route('reports.items', ['unduh' => 'csv']));
        $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString("\"Es Teh\";;6;", $csv->streamedContent());

        $kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $kasir->assignRole('Kasir');
        $this->actingAs($kasir)->get(route('reports.sales'))->assertForbidden();
        $this->get(route('reports.profit'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Rp44.000');
    }
}
