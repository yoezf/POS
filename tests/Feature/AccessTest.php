<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Who may do what in Phase 1: roles, owner guards, outlets and Panduan Awal. */
class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
    }

    private function userWithRole(string $role, array $attrs = []): User
    {
        $user = User::factory()->create($attrs);
        $user->assignRole($role);
        return $user;
    }

    public function test_cashier_cannot_open_management_pages(): void
    {
        $kasir = $this->userWithRole('Kasir');
        foreach (['/pengguna', '/outlet', '/peran', '/pengaturan', '/panduan-awal'] as $url) {
            $this->actingAs($kasir)->get($url)->assertForbidden();
        }
    }

    public function test_owner_is_sent_to_setup_until_it_is_done_but_cashier_is_not(): void
    {
        $owner = $this->userWithRole('Pemilik');
        $this->actingAs($owner)->get('/dasbor')->assertRedirect(route('setup.show'));
        $this->actingAs($this->userWithRole('Kasir'))->get('/dasbor')->assertOk();

        Setting::put(['setup_completed_at' => now()->toDateTimeString()]);
        $this->actingAs($owner)->get('/dasbor')->assertOk();
    }

    public function test_setup_saves_business_and_first_outlet(): void
    {
        Outlet::create(['name' => 'Outlet Utama']);
        $owner = $this->userWithRole('Pemilik');

        $this->actingAs($owner)->post('/panduan-awal', [
            'business_name' => 'Kedai Kopi Senja',
            'payment_methods' => ['cash', 'qris'],
            'receipt_paper' => '80',
            'receipt_footer' => 'Sampai jumpa!',
            'outlet_name' => 'Outlet Dago',
            'outlet_address' => 'Jl. Dago 10',
            'outlet_phone' => '0812',
        ])->assertRedirect(route('setup.show'))->assertSessionHasNoErrors();

        $this->assertSame('Kedai Kopi Senja', Setting::get('business_name'));
        $this->assertSame(['cash', 'qris'], Setting::paymentMethods());
        $this->assertSame('80', Setting::get('receipt_paper'));
        $this->assertNotNull(Setting::get('setup_completed_at'));
        $this->assertSame(1, Outlet::count());
        $this->assertSame('Outlet Dago', Outlet::first()->name);
    }

    public function test_admin_cannot_hand_out_or_touch_the_owner_role(): void
    {
        $admin = $this->userWithRole('Admin');
        $owner = $this->userWithRole('Pemilik');

        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Baru', 'username' => 'baru', 'role' => 'Pemilik', 'password' => 'rahasia123', 'is_active' => '1',
        ])->assertSessionHasErrors('role');
        $this->assertNull(User::where('username', 'baru')->first());

        $this->actingAs($admin)->get("/pengguna/{$owner->id}/edit")->assertForbidden();
    }

    public function test_last_active_owner_cannot_be_demoted_or_switched_off(): void
    {
        $owner = $this->userWithRole('Pemilik', ['username' => 'pemilik']);
        $base = ['name' => $owner->name, 'username' => 'pemilik', 'password' => ''];

        $this->actingAs($owner)->put("/pengguna/{$owner->id}", $base + ['role' => 'Admin', 'is_active' => '1'])->assertSessionHasErrors('role');
        $this->actingAs($owner)->put("/pengguna/{$owner->id}", $base + ['role' => 'Pemilik', 'is_active' => '0'])->assertSessionHasErrors('is_active');

        $this->assertTrue($owner->fresh()->hasRole('Pemilik'));
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_admin_creates_a_cashier_tied_to_an_outlet(): void
    {
        $outlet = Outlet::create(['name' => 'Outlet Dago']);
        $admin = $this->userWithRole('Admin');

        $this->actingAs($admin)->post('/pengguna', [
            'name' => 'Rina', 'username' => 'Rina.Kasir', 'role' => 'Kasir', 'outlet_id' => $outlet->id, 'password' => 'rahasia123', 'is_active' => '1',
        ])->assertSessionHasNoErrors();

        $rina = User::where('username', 'rina.kasir')->firstOrFail();
        $this->assertTrue($rina->hasRole('Kasir'));
        $this->assertSame([$outlet->id], $rina->outletIds());
        $this->assertFalse($rina->can('users.manage'));
    }

    public function test_owner_role_cannot_be_edited_and_new_roles_get_their_ticks(): void
    {
        $owner = $this->userWithRole('Pemilik');
        $pemilik = \Spatie\Permission\Models\Role::findByName('Pemilik');
        $this->actingAs($owner)->get("/peran/{$pemilik->id}/edit")->assertForbidden();

        $this->actingAs($owner)->post('/peran', ['name' => 'Kepala Outlet', 'permissions' => ['pos.sell', 'reports.sales']])->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['pos.sell', 'reports.sales'],
            \Spatie\Permission\Models\Role::findByName('Kepala Outlet')->permissions->pluck('name')->all());
    }

    public function test_the_last_active_outlet_cannot_be_switched_off(): void
    {
        $outlet = Outlet::create(['name' => 'Outlet Utama']);
        $owner = $this->userWithRole('Pemilik');

        $this->actingAs($owner)->put("/outlet/{$outlet->id}", ['name' => 'Outlet Utama', 'is_active' => '0'])->assertSessionHasErrors('is_active');
        $this->assertTrue($outlet->fresh()->is_active);
    }
}
