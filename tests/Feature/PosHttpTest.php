<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/** The kasir endpoints as the screen uses them, and who may do what. */
class PosHttpTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private Product $kopi;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['payment_methods' => ['cash', 'qris'], 'business_name' => 'Kedai Uji', 'setup_completed_at' => now()->toDateTimeString()]);
        $this->outlet = Outlet::create(['name' => 'Outlet A', 'address' => 'Jl. Uji 1']);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id, 'name' => 'Rina']);
        $this->kasir->assignRole('Kasir');
        $this->kopi = Product::create(['name' => 'Kopi Susu', 'type' => 'menu', 'unit_id' => 1, 'price' => 18000, 'track_stock' => false]);
    }

    private function pay(array $extra = [])
    {
        return $this->postJson('/kasir/bayar', array_merge([
            'outlet' => $this->outlet->id,
            'client_uuid' => (string) Str::uuid(),
            'items' => [['product_id' => $this->kopi->id, 'qty' => 2, 'note' => 'less sugar']],
            'payments' => [['method' => 'cash', 'amount' => 50000]],
        ], $extra));
    }

    public function test_kasir_screen_opens_shift_and_sells(): void
    {
        $this->actingAs($this->kasir)->get('/kasir')->assertOk()->assertSee('Kopi Susu');
        $this->pay()->assertStatus(422)->assertJsonValidationErrors('shift');

        $this->postJson('/kasir/shift', ['outlet' => $this->outlet->id, 'opening_cash' => 100000])->assertOk();
        $this->pay()->assertOk()->assertJson(['total' => 36000, 'change' => 14000]);

        $sale = Sale::firstOrFail();
        $this->get("/struk/{$sale->id}")->assertOk()->assertSee('KEDAI UJI')->assertSee('less sugar')->assertSee('Kembali');
        $this->getJson("/struk/{$sale->id}/escpos")->assertOk()->assertJsonStructure(['intent']);
        $this->assertStringContainsString('Kopi Susu', $this->getJson("/struk/{$sale->id}/whatsapp")->json('text'));
        $this->get('/penjualan')->assertOk()->assertSee($sale->number);
    }

    public function test_open_bill_save_load_and_delete(): void
    {
        $this->actingAs($this->kasir)->postJson('/kasir/shift', ['outlet' => $this->outlet->id, 'opening_cash' => 0]);
        $id = $this->postJson('/kasir/bill', ['outlet' => $this->outlet->id, 'label' => 'Meja 4', 'items' => [['product_id' => $this->kopi->id, 'qty' => 1]]])
            ->assertOk()->json('id');

        $this->getJson('/kasir/bills?outlet=' . $this->outlet->id)->assertOk()->assertJsonFragment(['label' => 'Meja 4']);
        $this->getJson("/kasir/bill/{$id}")->assertOk()->assertJsonPath('lines.0.name', 'Kopi Susu');
        $this->deleteJson("/kasir/bill/{$id}", ['outlet' => $this->outlet->id])->assertOk();
        $this->assertNull(Sale::find($id));
    }

    public function test_cashier_cannot_void_and_admin_can(): void
    {
        $this->actingAs($this->kasir)->postJson('/kasir/shift', ['outlet' => $this->outlet->id, 'opening_cash' => 0]);
        $this->pay()->assertOk();
        $sale = Sale::firstOrFail();

        $this->post("/penjualan/{$sale->id}/batal", ['reason' => 'tes'])->assertSessionHasErrors('pin'); // needs a supervisor's PIN
        $this->assertSame('paid', $sale->fresh()->status);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin)->post("/penjualan/{$sale->id}/batal", ['reason' => 'pelanggan batal'])->assertRedirect();
        $this->assertSame('void', $sale->fresh()->status);
    }

    public function test_other_outlets_and_roles_are_kept_out(): void
    {
        $other = Outlet::create(['name' => 'Outlet B']);
        $this->actingAs($this->kasir)->get('/kasir?outlet=' . $other->id)->assertForbidden();
        $this->postJson('/kasir/shift', ['outlet' => $other->id, 'opening_cash' => 0])->assertForbidden();

        $dapur = User::factory()->create();
        $dapur->assignRole('Dapur');
        $this->actingAs($dapur)->get('/kasir')->assertForbidden();
        $this->actingAs($dapur)->get('/penjualan')->assertForbidden();
    }

    public function test_receipt_of_another_outlet_is_not_shown(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('Pemilik');
        $other = Outlet::create(['name' => 'Outlet B']);
        $this->actingAs($owner)->postJson('/kasir/shift', ['outlet' => $other->id, 'opening_cash' => 0])->assertOk();
        $this->postJson('/kasir/bayar', [
            'outlet' => $other->id, 'items' => [['product_id' => $this->kopi->id, 'qty' => 1]], 'payments' => [['method' => 'qris', 'amount' => 18000]],
        ])->assertOk();

        $this->actingAs($this->kasir)->get('/struk/' . Sale::firstOrFail()->id)->assertNotFound();
    }

    public function test_closing_the_shift_shows_the_difference(): void
    {
        $this->actingAs($this->kasir)->postJson('/kasir/shift', ['outlet' => $this->outlet->id, 'opening_cash' => 100000]);
        $this->pay()->assertOk(); // 36000 cash
        $shift = \App\Models\Shift::firstOrFail();

        $this->post("/shift/{$shift->id}/tutup", ['counted_cash' => 136000])->assertRedirect()->assertSessionHas('ok', 'Shift ditutup. Uang di laci pas.');
        $this->assertFalse($shift->fresh()->isOpen());
    }
}
