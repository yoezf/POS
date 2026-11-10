<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Product pages, recipes through the form, stock pages and who may use them. */
class CatalogTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        $this->outlet = Outlet::create(['name' => 'Outlet Dago']);
    }

    private function as(string $role, array $attrs = []): User
    {
        $u = User::factory()->create($attrs);
        $u->assignRole($role);
        $this->actingAs($u);
        return $u;
    }

    private function unit(string $name): int
    {
        return Unit::where('name', $name)->value('id');
    }

    public function test_menu_saved_with_a_gram_recipe_on_a_kg_bahan_and_a_topping(): void
    {
        $this->as('Admin');
        $gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $this->unit('Kg'), 'cost' => 15000]);
        $keju = Product::create(['name' => '+ Keju', 'type' => 'topping', 'unit_id' => $this->unit('Pcs'), 'price' => 4000]);

        $this->post('/produk', [
            'name' => 'Es Teh Manis', 'type' => 'menu', 'unit_id' => $this->unit('Cup'), 'price' => 8000,
            'track_stock' => '1', 'is_active' => '1',
            'toppings' => [$keju->id],
            'recipe' => [['ingredient_id' => $gula->id, 'qty' => 20, 'unit_id' => $this->unit('Gram')]],
        ])->assertSessionHasNoErrors()->assertRedirect('/produk');

        $esTeh = Product::where('name', 'Es Teh Manis')->firstOrFail();
        $this->assertFalse($esTeh->track_stock, 'With a recipe the bahan carry the stock.');
        $this->assertSame([$keju->id], $esTeh->toppings->pluck('id')->all());
        $this->assertEqualsWithDelta(300, $esTeh->unitCost(), 0.01); // 0.02 kg x 15000
        $this->get('/produk')->assertOk()->assertSee('Es Teh Manis')->assertSee('Rp300');
    }

    public function test_recipe_unit_must_fit_the_bahan_and_bahan_only(): void
    {
        $this->as('Admin');
        $susu = Product::create(['name' => 'Susu', 'type' => 'bahan', 'unit_id' => $this->unit('Liter')]);
        $menu = Product::create(['name' => 'Kopi Susu', 'type' => 'menu', 'unit_id' => $this->unit('Cup')]);

        $this->post('/produk', [
            'name' => 'Latte', 'type' => 'menu', 'unit_id' => $this->unit('Cup'),
            'recipe' => [['ingredient_id' => $susu->id, 'qty' => 100, 'unit_id' => $this->unit('Gram')]],
        ])->assertSessionHasErrors('recipe.0.ingredient_id');

        $this->post('/produk', [
            'name' => 'Latte', 'type' => 'menu', 'unit_id' => $this->unit('Cup'),
            'recipe' => [['ingredient_id' => $menu->id, 'qty' => 1, 'unit_id' => $this->unit('Cup')]],
        ])->assertSessionHasErrors('recipe.0.ingredient_id');

        $this->assertNull(Product::where('name', 'Latte')->first());
    }

    public function test_a_bahan_cannot_use_itself_through_its_recipe(): void
    {
        $this->as('Admin');
        $saus = Product::create(['name' => 'Saus', 'type' => 'bahan', 'unit_id' => $this->unit('Kg')]);

        $this->put("/produk/{$saus->id}", [
            'name' => 'Saus', 'type' => 'bahan', 'unit_id' => $this->unit('Kg'),
            'recipe' => [['ingredient_id' => $saus->id, 'qty' => 1, 'unit_id' => $this->unit('Kg')]],
        ])->assertSessionHasErrors('recipe.0.ingredient_id');
    }

    public function test_opening_stock_and_a_correction_need_a_reason_and_show_on_the_stock_card(): void
    {
        $this->as('Gudang');
        $gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $this->unit('Kg')]);

        $this->post('/stok/atur', ['outlet' => $this->outlet->id, 'product_id' => $gula->id, 'mode' => 'opening', 'qty' => 12.5])->assertSessionHasNoErrors();
        $this->post('/stok/atur', ['outlet' => $this->outlet->id, 'product_id' => $gula->id, 'mode' => 'adjust', 'qty' => -0.5])->assertSessionHasErrors('note');
        $this->post('/stok/atur', ['outlet' => $this->outlet->id, 'product_id' => $gula->id, 'mode' => 'adjust', 'qty' => -0.5, 'note' => 'tumpah'])->assertSessionHasNoErrors();

        $this->assertEqualsWithDelta(12, (float) Stock::where('product_id', $gula->id)->value('qty'), 1e-6);
        $this->assertSame(['opening', 'adjust'], StockMovement::where('product_id', $gula->id)->orderBy('id')->pluck('type')->all());
        $this->get("/stok/kartu/{$gula->id}?outlet={$this->outlet->id}")->assertOk()->assertSee('tumpah')->assertSee('Stok awal');
        $this->get("/stok?outlet={$this->outlet->id}")->assertOk()->assertSee('Gula');
    }

    public function test_who_may_open_what(): void
    {
        $this->as('Kasir');
        $this->get('/produk')->assertForbidden();
        $this->get('/stok')->assertForbidden();

        $this->as('Gudang');
        $this->get('/produk')->assertForbidden();
        $this->get('/stok')->assertOk();

        $this->as('Admin');
        $this->get('/produk')->assertOk();
        $this->get('/kategori')->assertOk();
        $this->get('/satuan')->assertOk();
        $this->get('/produk/create?type=bahan')->assertOk();
    }

    public function test_staff_of_one_outlet_cannot_touch_another_outlets_stock(): void
    {
        $other = Outlet::create(['name' => 'Outlet Lain']);
        $gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $this->unit('Kg')]);
        $this->as('Gudang', ['outlet_id' => $this->outlet->id]);

        $this->get("/stok?outlet={$other->id}")->assertForbidden();
        $this->post('/stok/atur', ['outlet' => $other->id, 'product_id' => $gula->id, 'mode' => 'opening', 'qty' => 5])->assertForbidden();
        $this->assertSame(0, StockMovement::count());
    }

    public function test_a_unit_in_use_keeps_its_family(): void
    {
        $this->as('Admin');
        $gram = Unit::where('name', 'Gram')->firstOrFail();
        Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $gram->id]);

        $this->put("/satuan/{$gram->id}", ['name' => 'Gram', 'base_id' => $this->unit('Liter'), 'factor' => 0.001])->assertSessionHasErrors('base_id');
        $this->post('/satuan', ['name' => 'Ons', 'base_id' => $this->unit('Kg'), 'factor' => 0.1])->assertSessionHasNoErrors();
        $this->assertEqualsWithDelta(0.5, Unit::where('name', 'Ons')->first()->convert(5, Unit::find($this->unit('Kg'))), 1e-9);
    }
}
