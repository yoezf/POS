<?php

namespace Tests\Feature;

use App\Models\DeletedBill;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\InsightService;
use App\Services\SaleService;
use App\Services\StockOpsService;
use App\Services\StockService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InsightTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;
    private Product $ayam;
    private Product $geprek;
    private Supplier $pasar;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash'], 'business_name' => 'Dapur Uji']);
        $this->outlet = Outlet::create(['name' => 'Resto Pusat']);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id, 'name' => 'Sari']);
        $this->admin->assignRole('Admin');
        $kg = Unit::where('name', 'Kg')->value('id');
        $this->ayam = Product::create(['name' => 'Ayam fillet', 'type' => 'bahan', 'unit_id' => $kg, 'cost' => 55000, 'min_stock' => 2]);
        $this->geprek = Product::create(['name' => 'Ayam Geprek', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Porsi')->value('id'), 'price' => 22000, 'track_stock' => false]);
        RecipeItem::create(['product_id' => $this->geprek->id, 'ingredient_id' => $this->ayam->id, 'qty' => 150, 'unit_id' => Unit::where('name', 'Gram')->value('id')]);
        $this->pasar = Supplier::create(['name' => 'Pasar Induk', 'phone' => '0812-1111-2222']);
        app(StockOpsService::class)->purchase($this->admin, $this->outlet->id, $this->pasar->id, today()->subDays(10)->format('Y-m-d'), null,
            [['product_id' => $this->ayam->id, 'qty' => 5, 'unit_id' => $kg, 'price' => 55000]]);
        app(SaleService::class)->openShift($this->admin, $this->outlet->id, 100000);
    }

    private function sell(int $qty = 1)
    {
        return app(SaleService::class)->checkout($this->admin, $this->outlet->id, ['items' => [['product_id' => $this->geprek->id, 'qty' => $qty]], 'payments' => [['method' => 'cash', 'amount' => 22000 * $qty]]]);
    }

    public function test_price_rise_warns_after_the_purchase_and_on_the_dashboard(): void
    {
        $this->sell(4); // HPP 8.250 per porsi on record: margin 62.5%
        $this->assertTrue(app(InsightService::class)->marginAlerts()->isEmpty());

        $this->actingAs($this->admin)->post(route('purchases.store'), [
            'outlet' => $this->outlet->id, 'supplier_id' => $this->pasar->id, 'purchased_on' => today()->format('Y-m-d'),
            'lines' => [['product_id' => $this->ayam->id, 'qty' => 5, 'unit_id' => Unit::where('name', 'Kg')->value('id'), 'price' => 64000]],
        ])->assertSessionHas('warn', fn ($w) => str_contains($w, 'Harga Ayam fillet naik 16%') && str_contains($w, 'Ayam Geprek 63% → 56%'));

        $alert = app(InsightService::class)->marginAlerts()->first();
        $this->assertSame('Ayam Geprek', $alert->name);
        $this->assertTrue($alert->low && $alert->dropped);
        $this->get(route('dashboard'))->assertSee('Perlu perhatian')->assertSee('turun dari 63%');
    }

    public function test_deleted_open_bill_is_kept_and_flags_the_cashier(): void
    {
        $sales = app(SaleService::class);
        $this->sell();
        $bill = $sales->saveOpenBill($this->admin, $this->outlet->id, ['label' => 'Meja 5', 'items' => [['product_id' => $this->geprek->id, 'qty' => 2]]]);
        $this->actingAs($this->admin)->deleteJson(route('pos.bill.delete', $bill))->assertOk();

        $log = DeletedBill::sole();
        $this->assertSame(['Meja 5', 44000.0, true, $this->admin->id], [$log->label, $log->total, $log->kitchen, $log->user_id]);
        $this->assertSame([['name' => 'Ayam Geprek', 'qty' => 2]], $log->items);

        $row = app(InsightService::class)->cashiers([$this->outlet->id], today(), today())->firstWhere('name', 'Sari');
        $this->assertContains('1 open bill dihapus setelah dikirim ke dapur', $row->flags);
        $this->get(route('insights.cashiers'))->assertOk()->assertSee('1 sudah di dapur');
    }

    public function test_daily_summary_is_sent_to_the_owner(): void
    {
        $this->sell(2);
        Http::fake(['api.fonnte.com/*' => Http::response(['status' => true])]);
        $this->actingAs($this->admin)->put(route('settings.update'), [
            'business_name' => 'Dapur Uji', 'payment_methods' => ['cash'], 'receipt_paper' => '58',
            'margin_min' => 60, 'margin_drop' => 5, 'owner_whatsapp' => '0812-3456-7890', 'wa_token' => 'rahasia-token',
        ])->assertSessionHasNoErrors();
        $this->assertNotSame('rahasia-token', Setting::get('wa_token'), 'Token is stored encrypted.');
        $this->assertSame('6281234567890', Setting::get('owner_whatsapp'));

        $text = app(InsightService::class)->dailySummary($this->outlet, today());
        $this->assertStringContainsString('Penjualan bersih Rp44.000 (1 transaksi', $text);
        $this->assertStringContainsString('Terlaris: Ayam Geprek (2)', $text);

        $this->artisan('pos:summary')->assertSuccessful();
        Http::assertSent(fn (HttpRequest $r) => $r->hasHeader('Authorization', 'rahasia-token') && $r['target'] === '6281234567890'
            && str_contains($r['message'], 'Dapur Uji – Resto Pusat'));
        $this->assertTrue(json_decode(Setting::get('summary_last'), true)['ok']);

        $this->get(route('insights.summary'))->assertOk()->assertSee('Kirim ke owner sekarang');
    }

    public function test_shopping_list_groups_by_last_supplier(): void
    {
        $this->sell(30); // 4,5 kg of chicken out of 5
        $groups = app(InsightService::class)->shoppingList($this->outlet->id);
        $item = $groups['Pasar Induk']->first();
        $this->assertSame('Ayam fillet', $item->name);
        $this->assertEqualsWithDelta(0.5, $item->stock, 1e-6);
        $this->assertEqualsWithDelta(2.0, $item->buy, 1e-6); // 4.5/14*7 - 0.5 = 1.75, rounded up to half a kg; min stock 2 - 0.5 = 1.5
        $this->actingAs($this->admin)->get(route('insights.shopping'))->assertOk()->assertSee('wa.me/6281211112222', false);
    }

    public function test_gratis_has_none_of_it(): void
    {
        Setting::put(['installed_at' => today()->subDays(30)->toDateString()]);
        $this->actingAs($this->admin)->get(route('insights.summary'))->assertRedirect(route('plan.show', ['fitur' => 'alerts']));
        $this->get(route('insights.shopping'))->assertRedirect(route('plan.show', ['fitur' => 'purchases']));
    }
}
