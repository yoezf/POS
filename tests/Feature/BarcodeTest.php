<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Support\Barcode;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BarcodeTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash']]);
        $outlet = Outlet::create(['name' => 'A']);
        $this->admin = User::factory()->create(['outlet_id' => $outlet->id]);
        $this->admin->assignRole('Admin');
        $this->kasir = User::factory()->create(['outlet_id' => $outlet->id]);
        $this->kasir->assignRole('Kasir');
    }

    private function form(array $extra = []): array
    {
        return $extra + ['name' => 'Air Mineral', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 5000, 'is_active' => 1];
    }

    public function test_the_ean13_check_digit_and_the_in_store_generator(): void
    {
        $this->assertSame(7, Barcode::ean13Check('590123412345'));       // 5901234123457, a known EAN-13
        $this->assertTrue(Barcode::validEan13('5901234123457'));
        $this->assertFalse(Barcode::validEan13('5901234123458'));
        $this->assertFalse(Barcode::validEan13('59012341234'));

        $a = Barcode::generate();
        $b = Barcode::generate();
        $this->assertNotSame($a, $b);
        foreach ([$a, $b] as $code) {
            $this->assertTrue(Barcode::validEan13($code));
            $this->assertSame('2', $code[0]);                              // the range for a shop's own labels
        }
    }

    public function test_a_barcode_is_saved_trimmed_unique_and_may_stay_empty(): void
    {
        $this->actingAs($this->admin);
        $this->post(route('products.store'), $this->form(['barcode' => ' 8999999012342 ']))->assertSessionHasNoErrors();
        $this->assertSame('8999999012342', Product::sole()->barcode);

        $this->post(route('products.store'), $this->form(['name' => 'Teh', 'barcode' => '8999999012342']))->assertSessionHasErrors('barcode');   // taken
        $this->post(route('products.store'), $this->form(['name' => 'Salah', 'barcode' => '8999999012345']))->assertSessionHasErrors('barcode');   // wrong check digit
        $this->post(route('products.store'), $this->form(['name' => 'Lokal', 'barcode' => 'KOPI-01']))->assertSessionHasNoErrors();                // a shop's own short code is fine
        $this->post(route('products.store'), $this->form(['name' => 'Kopi', 'barcode' => 'ab#c']))->assertSessionHasErrors('barcode');           // not a barcode
        $this->post(route('products.store'), $this->form(['name' => 'Roti']))->assertSessionHasNoErrors();
        $this->post(route('products.store'), $this->form(['name' => 'Kue', 'barcode' => '']))->assertSessionHasNoErrors();                      // any number may have none

        $first = Product::where('name', 'Air Mineral')->first();
        $this->put(route('products.update', $first), $this->form(['barcode' => '8999999012342']))->assertSessionHasNoErrors();                  // its own is fine
        $this->assertSame(2, Product::whereNull('barcode')->count());
    }

    public function test_only_product_managers_get_a_new_barcode_and_it_is_valid_and_unused(): void
    {
        $this->actingAs($this->kasir)->getJson(route('products.barcode'))->assertForbidden();
        $code = $this->actingAs($this->admin)->getJson(route('products.barcode'))->assertOk()->json('code');
        $this->assertTrue(Barcode::validEan13($code));
        $this->assertFalse(Product::where('barcode', $code)->exists());
    }

    public function test_the_kasir_gets_the_barcodes_and_a_scan_button_and_the_list_searches_by_barcode(): void
    {
        Product::create(['name' => 'Air Mineral', 'barcode' => '8999999012342', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 5000, 'track_stock' => false]);
        Product::create(['name' => 'Teh', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 6000, 'track_stock' => false]);

        $this->actingAs($this->kasir);
        $products = collect($this->getJson(route('pos.catalog'))->assertOk()->json('products'))->keyBy('name');
        $this->assertSame('8999999012342', $products['Air Mineral']['barcode']);
        $this->assertNull($products['Teh']['barcode']);
        $this->get(route('pos.show'))->assertOk()->assertSee('Scan barcode')->assertSee('scanVideo', false);

        $this->actingAs($this->admin)->get(route('products.index', ['q' => '8999999012342']))->assertOk()->assertSee('Air Mineral')->assertDontSee('Teh');
    }
}
