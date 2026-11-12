<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Service and PB1 are ticked by the cashier per sale; unticked means not charged. */
class ChargeTickTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private Product $nasi;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash']]);
        $this->outlet = Outlet::create(['name' => 'Resto', 'tax_name' => 'PB1', 'tax_rate' => 10, 'service_rate' => 5]);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->nasi = Product::create(['name' => 'Nasi', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 50000, 'track_stock' => false]);
        app(SaleService::class)->openShift($this->kasir, $this->outlet->id, 0);
    }

    private function sell(array $extra = [])
    {
        return app(SaleService::class)->checkout($this->kasir, $this->outlet->id, $extra + [
            'items' => [['product_id' => $this->nasi->id, 'qty' => 2]], 'payments' => [['method' => 'cash', 'amount' => 200000]],     // 100.000
        ]);
    }

    public function test_each_charge_applies_only_when_ticked(): void
    {
        $none = $this->sell(['charge_service' => false, 'charge_tax' => false]);
        $this->assertSame([0.0, 0.0, 100000.0, 0.0, 0.0], [$none->service, $none->tax, $none->total, $none->service_rate, $none->tax_rate]);
        $this->assertNull($none->tax_name);

        $service = $this->sell(['charge_service' => true, 'charge_tax' => false]);
        $this->assertSame([5000.0, 0.0, 105000.0], [$service->service, $service->tax, $service->total]);

        $tax = $this->sell(['charge_service' => false, 'charge_tax' => true]);
        $this->assertSame([0.0, 10000.0, 110000.0, 'PB1'], [$tax->service, $tax->tax, $tax->total, $tax->tax_name]);

        $both = $this->sell(['charge_service' => true, 'charge_tax' => true]);
        $this->assertSame([5000.0, 10500.0, 115500.0], [$both->service, $both->tax, $both->total]);   // tax on base + service, as before
    }

    public function test_a_screen_that_sends_no_flags_keeps_the_old_way(): void
    {
        $this->assertSame([5000.0, 10500.0, 115500.0], array_map(fn ($k) => $this->sell()->{$k}, ['service', 'tax', 'total']));
        $take = $this->sell(['takeaway' => true]);
        $this->assertSame([0.0, 10000.0, 110000.0], [$take->service, $take->tax, $take->total]);
    }

    public function test_included_prices_work_out_only_what_is_ticked(): void
    {
        $this->outlet->update(['prices_include_tax' => true, 'service_rate' => 0]);
        $ticked = $this->sell(['charge_service' => false, 'charge_tax' => true]);
        $this->assertSame([0.0, 9091.0, 100000.0], [$ticked->service, $ticked->tax, $ticked->total]);
        $unticked = $this->sell(['charge_service' => false, 'charge_tax' => false]);
        $this->assertSame([0.0, 0.0, 100000.0], [$unticked->service, $unticked->tax, $unticked->total]);   // the price is the price; nothing declared
    }

    public function test_an_open_bill_remembers_what_was_ticked_and_the_kasir_gets_it_back(): void
    {
        $this->actingAs($this->kasir);
        $bill = $this->postJson(route('pos.bill.save'), [
            'items' => [['product_id' => $this->nasi->id, 'qty' => 2]], 'label' => 'Meja 3', 'charge_service' => true, 'charge_tax' => false,
        ])->assertOk()->json();

        $back = $this->getJson(route('pos.bill', $bill['id']))->assertOk();
        $this->assertTrue($back->json('charge_service'));
        $this->assertFalse($back->json('charge_tax'));

        $sale = $this->postJson(route('pos.checkout'), [
            'items' => [['product_id' => $this->nasi->id, 'qty' => 2]], 'sale_id' => $bill['id'], 'charge_service' => true, 'charge_tax' => false,
            'payments' => [['method' => 'cash', 'amount' => 105000]],
        ])->assertOk();
        $this->assertEquals(105000, $sale->json('total'));
    }

    public function test_the_kasir_page_offers_both_boxes_with_the_rates(): void
    {
        $this->actingAs($this->kasir)->get(route('pos.show'))->assertOk()->assertSee('Kenakan service', false)->assertSee('serviceRate', false);
    }
}
