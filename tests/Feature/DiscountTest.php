<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Promo;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DiscountTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private User $admin;
    private Product $menu;
    private SaleService $sales;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['payment_methods' => ['cash']]);
        $this->outlet = Outlet::create(['name' => 'A']);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');
        $this->admin->forceFill(['pin_hash' => Hash::make('4321')])->save();
        $this->menu = Product::create(['name' => 'Nasi', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 50000, 'track_stock' => false]);
        $this->sales = app(SaleService::class);
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);
    }

    private function sell(array $extra = [], ?User $by = null)
    {
        return $this->sales->checkout($by ?? $this->kasir, $this->outlet->id, $extra + [
            'items' => [['product_id' => $this->menu->id, 'qty' => 2]], // 100.000
            'payments' => [['method' => 'cash', 'amount' => 200000]],
        ]);
    }

    private function refused(array $extra, string $field = 'discount'): void
    {
        try {
            $this->sell($extra);
            $this->fail('Expected the discount to be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_promo_percent_is_capped_and_labelled_on_the_sale(): void
    {
        $promo = Promo::create(['name' => 'Happy Hour', 'type' => 'percent', 'value' => 20, 'max_discount' => 15000]);
        $sale = $this->sell(['promo_id' => $promo->id, 'discount' => 99999]); // a cashier cannot overrule the promo
        $this->assertEqualsWithDelta(15000, $sale->discount, 0.01);
        $this->assertSame([$promo->id, 'Happy Hour'], [$sale->promo_id, $sale->discount_label]);
        $this->assertEqualsWithDelta(85000, $sale->total, 0.01);
    }

    public function test_promo_rules_are_enforced_by_the_server(): void
    {
        $this->refused(['promo_id' => Promo::create(['name' => 'Min', 'type' => 'amount', 'value' => 5000, 'min_spend' => 150000])->id]);
        $this->refused(['promo_id' => Promo::create(['name' => 'Off', 'type' => 'amount', 'value' => 5000, 'is_active' => false])->id]);
        $this->refused(['promo_id' => Promo::create(['name' => 'Other', 'type' => 'amount', 'value' => 5000, 'outlet_id' => Outlet::create(['name' => 'B'])->id])->id]);
        $this->refused(['promo_id' => Promo::create(['name' => 'Past', 'type' => 'amount', 'value' => 5000, 'ends_on' => now()->subDay()->toDateString()])->id]);
        $other = now()->dayOfWeekIso % 7 + 1;
        $this->refused(['promo_id' => Promo::create(['name' => 'Day', 'type' => 'amount', 'value' => 5000, 'days' => [$other]])->id]);
        $this->refused(['promo_id' => 9999]);
    }

    public function test_cashier_manual_discount_needs_a_reason_and_a_pin_above_the_limit(): void
    {
        $this->refused(['discount_percent' => 5]);                                  // no reason
        $sale = $this->sell(['discount_percent' => 10, 'discount_reason' => 'pelanggan lama']);
        $this->assertEqualsWithDelta(10000, $sale->discount, 0.01);
        $this->assertSame('Diskon 10%', $sale->discount_label);
        $this->assertSame(0, Approval::count());                                    // within the limit: no PIN, no approval

        $this->refused(['discount_percent' => 30, 'discount_reason' => 'komplain'], 'discount');                 // over the limit, no PIN
        $this->refused(['discount_percent' => 30, 'discount_reason' => 'komplain', 'discount_pin' => '0000']);   // wrong PIN
        $sale = $this->sell(['discount' => 30000, 'discount_reason' => 'komplain', 'discount_pin' => '4321']);
        $this->assertEqualsWithDelta(30000, $sale->discount, 0.01);
        $a = Approval::sole();
        $this->assertSame(['discount', $this->kasir->id, $this->admin->id, $sale->number], [$a->action, $a->requested_by, $a->approved_by, $a->reference]);
    }

    public function test_limit_zero_means_every_manual_discount_needs_a_pin(): void
    {
        Setting::put(['discount_limit_pct' => '0']);
        $this->refused(['discount_percent' => 1, 'discount_reason' => 'x']);
        $this->assertEqualsWithDelta(1000, $this->sell(['discount_percent' => 1, 'discount_reason' => 'x', 'discount_pin' => '4321'])->discount, 0.01);
    }

    public function test_admin_gives_any_discount_without_a_reason_but_never_more_than_the_bill(): void
    {
        $this->sales->openShift($this->admin, $this->outlet->id, 0);
        $this->assertEqualsWithDelta(60000, $this->sell(['discount_percent' => 60], $this->admin)->discount, 0.01);
        $this->expectException(ValidationException::class);
        $this->sell(['discount' => 100001], $this->admin);
    }

    public function test_promo_pages_follow_permission(): void
    {
        Setting::put(['setup_completed_at' => now()->toDateTimeString()]);
        $this->actingAs($this->kasir)->get(route('promos.index'))->assertForbidden();
        $this->actingAs($this->admin)->post(route('promos.store'), [
            'name' => 'Voucher 5rb', 'type' => 'amount', 'value' => 5000, 'code' => 'HEMAT5', 'days' => [1, 2, 3], 'time_from' => '14:00', 'time_to' => '17:00', 'is_active' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect(route('promos.index'));
        $p = Promo::sole();
        $this->assertSame([1, 2, 3], $p->days);
        $this->actingAs($this->admin)->get(route('promos.index'))->assertOk()->assertSee('Voucher 5rb')->assertSee('HEMAT5');
        $this->actingAs($this->admin)->post(route('promos.store'), ['name' => 'Salah', 'type' => 'percent', 'value' => 150])->assertSessionHasErrors('value');
        $this->actingAs($this->kasir)->get(route('pos.show'))->assertOk()->assertSee('Voucher 5rb');
    }
}
