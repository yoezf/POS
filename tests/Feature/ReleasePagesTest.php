<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReleasePagesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $u = User::factory()->create(['outlet_id' => Outlet::firstOrCreate(['name' => 'Outlet A'])->id]);
        $u->assignRole($role);
        return $u;
    }

    public function test_device_test_works_for_a_cashier(): void
    {
        (new RolesSeeder())->run();
        $this->actingAs($this->user('Kasir'));
        $this->get(route('device.test'))->assertOk()->assertSee('Tes printer Bluetooth');
        $this->get(route('device.receipt'))->assertOk()->assertSee('TES PRINTER')->assertSee('12345678901234567890123456789012');
        $intent = $this->get(route('device.escpos'))->assertOk()->json('intent');
        $this->assertStringStartsWith('intent:base64,', $intent);
        $this->assertStringContainsString('TES PRINTER', base64_decode(substr($intent, 14, strpos($intent, '#') - 14)));
    }

    public function test_guide_shows_only_the_sections_of_the_role(): void
    {
        (new RolesSeeder())->run();
        $this->actingAs($this->user('Dapur'))->get(route('help'))->assertOk()
            ->assertSee('Layar Dapur')->assertDontSee('Mulai pertama kali')->assertDontSee('Tutup shift');
        $this->actingAs($this->user('Pemilik'))->get(route('help'))->assertOk()
            ->assertSee('Mulai pertama kali')->assertSee('Laba rugi')->assertSee(route('products.import'), false);
    }

    public function test_setup_points_the_owner_to_product_creation_after_saving(): void
    {
        (new RolesSeeder())->run();
        $this->actingAs($this->user('Pemilik'));

        $this->get(route('setup.show'))->assertOk()->assertSee('Siapkan kasir pertama');
        $this->followingRedirects()->post(route('setup.store'), [
            'business_name' => 'Kedai Uji',
            'outlet_name' => 'Outlet Uji',
            'payment_methods' => ['cash'],
            'receipt_paper' => '58',
        ])->assertOk()->assertSee('Pengaturan tersimpan')
            ->assertSee('Tambah produk')
            ->assertSee('href="' . route('products.create') . '"', false);
    }
}
