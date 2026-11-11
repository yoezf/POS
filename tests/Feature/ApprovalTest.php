<?php

namespace Tests\Feature;

use App\Models\Approval;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class ApprovalTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private User $admin;
    private Sale $sale;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash']]);
        $this->outlet = Outlet::create(['name' => 'A']);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id, 'name' => 'Bu Admin']);
        $this->admin->assignRole('Admin');
        $this->admin->forceFill(['pin_hash' => Hash::make('4321')])->save();

        $menu = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 8000, 'track_stock' => false]);
        app(SaleService::class)->openShift($this->kasir, $this->outlet->id, 0);
        $this->sale = app(SaleService::class)->checkout($this->kasir, $this->outlet->id, [
            'items' => [['product_id' => $menu->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 8000]],
        ]);
        $this->actingAs($this->kasir);
    }

    private function void(array $extra = [])
    {
        return $this->post(route('sales.void', $this->sale), ['reason' => 'salah input'] + $extra);
    }

    public function test_cashier_cannot_void_without_a_pin(): void
    {
        $this->void()->assertSessionHasErrors('pin');
        $this->assertSame('paid', $this->sale->fresh()->status);
    }

    public function test_a_supervisor_pin_lets_the_void_through_and_is_logged(): void
    {
        $this->void(['pin' => '4321'])->assertSessionHasNoErrors();
        $this->assertSame('void', $this->sale->fresh()->status);
        $a = Approval::sole();
        $this->assertSame([$this->kasir->id, $this->admin->id, 'void', $this->sale->number], [$a->requested_by, $a->approved_by, $a->action, $a->reference]);
    }

    public function test_wrong_pin_is_refused_and_locks_after_five_tries(): void
    {
        RateLimiter::clear('approve:' . $this->kasir->id);
        for ($i = 0; $i < 5; $i++) {
            $this->void(['pin' => '0000'])->assertSessionHasErrors('pin');
        }
        $this->void(['pin' => '4321'])->assertSessionHasErrors('pin'); // even the right one waits
        $this->assertSame('paid', $this->sale->fresh()->status);
    }

    public function test_pin_of_someone_without_the_permission_does_not_count(): void
    {
        $other = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $other->assignRole('Kasir');
        $other->forceFill(['pin_hash' => Hash::make('1111')])->save();
        $this->void(['pin' => '1111'])->assertSessionHasErrors('pin');
    }

    public function test_owner_voids_without_a_pin_and_nothing_is_logged(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('Pemilik');
        $this->actingAs($owner)->void()->assertSessionHasNoErrors();
        $this->assertSame('void', $this->sale->fresh()->status);
        $this->assertSame(0, Approval::count());
    }

    public function test_pins_are_digits_and_never_shared(): void
    {
        $this->actingAs($this->admin);
        $form = ['name' => 'Budi', 'username' => 'budi', 'role' => 'Kasir', 'password' => 'rahasia123', 'is_active' => 1];
        $this->post(route('users.store'), $form + ['pin' => 'abcd'])->assertSessionHasErrors('pin');
        $this->post(route('users.store'), $form + ['pin' => '4321'])->assertSessionHasErrors('pin'); // taken by the admin
        $this->post(route('users.store'), $form + ['pin' => '7788'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('7788', User::where('username', 'budi')->value('pin_hash')));
    }
}
