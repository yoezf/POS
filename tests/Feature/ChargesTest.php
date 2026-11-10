<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Support\Charges;
use App\Support\ReceiptText;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ChargesTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;
    private Product $nasi;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['payment_methods' => ['cash', 'qris']]);
        $this->outlet = Outlet::create(['name' => 'Resto Pusat', 'tax_name' => 'PB1', 'tax_rate' => 10, 'service_rate' => 5]);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');
        $this->nasi = Product::create(['name' => 'Nasi Goreng', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 50000, 'track_stock' => false]);
        app(SaleService::class)->openShift($this->admin, $this->outlet->id, 0);
    }

    private function sell(array $extra = [])
    {
        return app(SaleService::class)->checkout($this->admin, $this->outlet->id, array_merge([
            'items' => [['product_id' => $this->nasi->id, 'qty' => 2]],
            'payments' => [['method' => 'cash', 'amount' => 200000]],
        ], $extra));
    }

    public function test_the_math(): void
    {
        $c = Charges::compute(100000, 5, 10, false);
        $this->assertSame([5000.0, 10500.0, 115500.0], [$c['service'], $c['tax'], $c['total']]);
        $c = Charges::compute(115500, 5, 10, true);
        $this->assertSame([5000.0, 10500.0, 115500.0], [$c['service'], $c['tax'], $c['total']]);
        $c = Charges::compute(20000, 0, 10, true);
        $this->assertSame([0.0, 1818.0, 20000.0], [$c['service'], $c['tax'], $c['total']]);
        $c = Charges::compute(33333, 0, 0, false);
        $this->assertSame([0.0, 0.0, 33333.0], [$c['service'], $c['tax'], $c['total']]);
    }

    public function test_added_on_top_with_discount_receipt_and_report(): void
    {
        // 100.000 - 10.000 discount = 90.000; service 4.500; PB1 10% of 94.500 = 9.450; total 103.950
        $sale = $this->sell(['discount' => 10000]);
        $this->assertSame([4500.0, 9450.0, 103950.0], [$sale->service, $sale->tax, $sale->total]);
        $this->assertSame('PB1', $sale->tax_name);

        $lines = implode("\n", ReceiptText::lines($sale->fresh()));
        $this->assertMatchesRegularExpression('/Service 5%\s+4\.500/', $lines);
        $this->assertMatchesRegularExpression('/PB1 10%\s+9\.450/', $lines);
        $this->assertMatchesRegularExpression('/TOTAL\s+103\.950/', $lines);

        $r = app(ReportService::class)->sales([$this->outlet->id], today(), today());
        $this->assertEqualsWithDelta(94500, $r['net'], 0.01, 'Net keeps the service, leaves the tax out.');
        $this->assertEqualsWithDelta(9450, $r['tax'], 0.01);
        $this->assertEqualsWithDelta(94500, app(ReportService::class)->profit([$this->outlet->id], today(), today())['net'], 0.01);
    }

    public function test_takeaway_has_no_service_and_paying_short_is_refused(): void
    {
        $sale = $this->sell(['takeaway' => true]);
        $this->assertSame([0.0, 10000.0, 110000.0], [$sale->service, $sale->tax, $sale->total]);
        $this->assertTrue($sale->takeaway);
        $this->assertStringContainsString('BUNGKUS', implode("\n", ReceiptText::lines($sale->fresh())));

        $this->expectException(ValidationException::class);
        $this->sell(['payments' => [['method' => 'qris', 'amount' => 100000]]]); // without the charges: refused
    }

    public function test_open_bill_total_carries_the_charges(): void
    {
        $bill = app(SaleService::class)->saveOpenBill($this->admin, $this->outlet->id, ['items' => [['product_id' => $this->nasi->id, 'qty' => 1]], 'label' => 'Meja 3']);
        $this->assertEqualsWithDelta(57750, $bill->total, 0.01); // 50.000 + 2.500 + 5.250
    }

    public function test_prices_that_already_include_tax(): void
    {
        $this->outlet->update(['service_rate' => 0, 'prices_include_tax' => true]);
        $sale = $this->sell();
        $this->assertSame([0.0, 9091.0, 100000.0], [$sale->service, $sale->tax, $sale->total]);
        $lines = implode("\n", ReceiptText::lines($sale->fresh()));
        $this->assertMatchesRegularExpression('/TOTAL\s+100\.000/', $lines);
        $this->assertMatchesRegularExpression('/Termasuk PB1 10%\s+9\.091/', $lines);
        $this->assertStringNotContainsString('Subtotal', $lines);
    }

    public function test_outlet_form_saves_the_rates(): void
    {
        $this->actingAs($this->admin)->put(route('outlets.update', $this->outlet), [
            'name' => 'Resto Pusat', 'is_active' => 1, 'tax_name' => 'PBJT', 'tax_rate' => '10', 'service_rate' => '', 'prices_include_tax' => '1',
        ])->assertRedirect(route('outlets.index'));
        $o = $this->outlet->fresh();
        $this->assertSame(['PBJT', 10.0, 0.0, true], [$o->tax_name, $o->tax_rate, $o->service_rate, $o->prices_include_tax]);
    }
}
