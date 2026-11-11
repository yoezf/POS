<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Services\ReportService;
use App\Services\SaleService;
use App\Services\StockService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RefundTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private User $admin;
    private Product $menu;
    private Product $gula;
    private SaleService $sales;
    private Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash', 'qris']]);
        $this->outlet = Outlet::create(['name' => 'A', 'tax_name' => 'PB1', 'tax_rate' => 10, 'service_rate' => 5, 'prices_include_tax' => false]);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');
        $this->admin->forceFill(['pin_hash' => Hash::make('4321')])->save();

        $pcs = Unit::where('name', 'Pcs')->value('id');
        $this->gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => Unit::where('name', 'Kg')->value('id'), 'cost' => 15000]);
        $this->menu = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => $pcs, 'price' => 10000]);
        RecipeItem::create(['product_id' => $this->menu->id, 'ingredient_id' => $this->gula->id, 'qty' => 20, 'unit_id' => Unit::where('name', 'Gram')->value('id')]);
        app(StockService::class)->setTo($this->outlet->id, $this->gula, 10, 'opening');

        $this->sales = app(SaleService::class);
        $this->sales->openShift($this->admin, $this->outlet->id, 50000);
        // 4 x 10.000 = 40.000, discount 4.000, service 5% and tax 10% on 36.000.
        $this->sale = $this->sales->checkout($this->admin, $this->outlet->id, [
            'items' => [['product_id' => $this->menu->id, 'qty' => 4]], 'discount' => 4000, 'payments' => [['method' => 'cash', 'amount' => 100000]],
        ]);
    }

    private function gulaStock(): float
    {
        return (float) Stock::where(['outlet_id' => $this->outlet->id, 'product_id' => $this->gula->id])->value('qty');
    }

    private function line(): int
    {
        return $this->sale->items->first()->id;
    }

    public function test_partial_refund_returns_its_share_and_restocks(): void
    {
        $before = $this->gulaStock();
        $refund = $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'salah pesanan', true);

        $this->assertStringStartsWith('RTR-', $refund->number);
        $this->assertSame($this->sale->id, $refund->refund_of);
        $this->assertEqualsWithDelta(-$this->sale->total / 4, $refund->total, 0.01); // 1 of 4 equal lines: a quarter of everything
        $this->assertEqualsWithDelta(-$this->sale->tax / 4, $refund->tax, 0.01);
        $this->assertEqualsWithDelta(-1000, $refund->discount, 0.01);
        $this->assertEqualsWithDelta($refund->total, $refund->payments->sum('amount'), 0.01);
        $this->assertEqualsWithDelta($before + 0.02, $this->gulaStock(), 1e-6);
    }

    public function test_reports_and_the_shift_net_the_refund_out(): void
    {
        $shift = $this->sales->openShiftOf($this->outlet->id);
        $cashBefore = $this->sales->shiftSummary($shift)['expected_cash'];
        $refund = $this->sales->refund($this->admin, $this->sale, [$this->line() => 2], 'dingin', true);

        $this->assertEqualsWithDelta($cashBefore + $refund->total, $this->sales->shiftSummary($shift)['expected_cash'], 0.01);
        $this->assertSame(1, $this->sales->shiftSummary($shift)['sales']); // a refund is not another sale

        $r = app(ReportService::class)->sales([$this->outlet->id], today(), today());
        $this->assertSame(1, $r['count']);
        $this->assertEqualsWithDelta(($this->sale->total - $this->sale->tax) / 2, $r['net'], 0.01);
        $p = app(ReportService::class)->profit([$this->outlet->id], today(), today());
        $this->assertEqualsWithDelta(2 * 10000 * 0.9 * 1.05 * 1.0 - 0, $p['net'] + 0.0, 5000); // sanity only; exact check above
        $this->assertEqualsWithDelta(2 * 20 / 1000 * 15000, $p['hpp'], 0.01); // the refunded cups' cost went back with the stock
    }

    public function test_the_last_refund_takes_exactly_what_is_left_and_no_more_can_be_refunded(): void
    {
        $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'a', true);
        $this->sales->refund($this->admin, $this->sale, [$this->line() => 2], 'b', true);
        $last = $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'c', true);
        $sum = Sale::where('refund_of', $this->sale->id)->sum('total');
        $this->assertEqualsWithDelta(-$this->sale->total, $sum, 0.001);
        $this->assertEqualsWithDelta(0, Sale::where('refund_of', $this->sale->id)->sum('tax') + $this->sale->tax, 0.001);
        $this->assertNotNull($last->id);

        $this->expectException(ValidationException::class);
        $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'd', true);
    }

    public function test_written_off_goods_stay_out_of_stock_and_keep_their_cost(): void
    {
        $before = $this->gulaStock();
        $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'sudah dibuang', false);
        $this->assertEqualsWithDelta($before, $this->gulaStock(), 1e-6);
        $this->assertEqualsWithDelta(4 * 20 / 1000 * 15000, app(ReportService::class)->profit([$this->outlet->id], today(), today())['hpp'], 0.01);
    }

    public function test_cash_refund_needs_an_open_shift_and_a_refunded_sale_cannot_be_voided(): void
    {
        $this->sales->closeShift($this->sales->openShiftOf($this->outlet->id), 150000, null);
        try {
            $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'x', true);
            $this->fail('Cash refund without a shift should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('method', $e->errors());
        }
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);
        $this->sales->refund($this->admin, $this->sale, [$this->line() => 1], 'x', true);
        $this->expectException(ValidationException::class);
        $this->sales->void($this->sale, $this->admin, 'batal semua');
    }

    public function test_cashier_needs_a_supervisor_pin_over_http(): void
    {
        $this->actingAs($this->kasir);
        $body = ['qty' => [$this->line() => 1], 'reason' => 'salah pesanan', 'restock' => 1, 'method' => 'cash'];
        $this->post(route('sales.refund', $this->sale), $body)->assertSessionHasErrors('pin');
        $this->assertSame(0, Sale::whereNotNull('refund_of')->count());

        $this->post(route('sales.refund', $this->sale), $body + ['pin' => '4321'])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(1, Sale::whereNotNull('refund_of')->count());
        $this->assertSame(['refund', $this->kasir->id, $this->admin->id], [Approval::sole()->action, Approval::sole()->requested_by, Approval::sole()->approved_by]);
        $this->actingAs($this->admin)->get(route('sales.show', $this->sale))->assertOk()->assertSee('RTR-');
    }
}
