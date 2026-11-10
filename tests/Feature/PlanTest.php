<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use App\Support\Plan;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Packages, trial, licenses and their locks. Signed with tests/fixtures/license-test-key.pem, never the real key. */
class PlanTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $owner;
    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        $this->key = file_get_contents(base_path('tests/fixtures/license-test-key.pem'));
        config(['pos.license_public_key' => openssl_pkey_get_details(openssl_pkey_get_private($this->key))['key'], 'app.url' => 'http://resto.contoh.id']);
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash']]);
        $this->outlet = Outlet::create(['name' => 'Resto Pusat', 'tax_rate' => 10, 'service_rate' => 5]);
        $this->owner = User::factory()->create(['outlet_id' => null]);
        $this->owner->assignRole('Pemilik');
    }

    private function license(array $over = []): string
    {
        $b64 = fn ($s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $body = $b64(json_encode($over + ['v' => 1, 'no' => 'L1', 'biz' => 'Resto Contoh', 'plan' => 'usaha', 'outlets' => 1,
            'domain' => 'resto.contoh.id', 'until' => today()->addMonth()->format('Y-m-d'), 'issued' => today()->format('Y-m-d')]));
        openssl_sign('POS1.' . $body, $sig, $this->key, OPENSSL_ALGO_SHA256);
        return 'POS1.' . $body . '.' . $b64($sig);
    }

    private function trialEnded(): void
    {
        Setting::put(['installed_at' => today()->subDays(30)->toDateString()]);
    }

    public function test_new_install_runs_a_pro_trial_then_falls_back_to_gratis(): void
    {
        Setting::put(['installed_at' => today()->subDays(13)->toDateString()]);
        $this->assertSame(['pro', 'trial'], [Plan::status()['plan'], Plan::status()['source']]);
        $this->assertTrue(Plan::has('transfer'));

        $this->trialEnded();
        $s = Plan::status();
        $this->assertSame(['gratis', true], [$s['plan'], $s['expired']]);
        $this->assertFalse(Plan::has('kitchen'));
    }

    public function test_license_codes_are_checked(): void
    {
        $this->assertNotNull(Plan::verify($this->license())[0]);
        $this->assertStringContainsString('tidak sah', Plan::verify(substr($this->license(), 0, -3) . 'AAA')[1]);
        // Someone upgrades their own code to Pro: the old signature no longer matches.
        [, $body, $sig] = explode('.', $this->license());
        $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);
        $forged = rtrim(strtr(base64_encode(json_encode(['plan' => 'pro', 'outlets' => 99] + $payload)), '+/', '-_'), '=');
        $this->assertStringContainsString('tidak sah', Plan::verify("POS1.$forged.$sig")[1]);
        $this->assertStringContainsString('lain.id', Plan::verify($this->license(['domain' => 'lain.id']))[1]);
        $this->assertStringContainsString('tidak lengkap', Plan::verify('halo')[1]);
    }

    public function test_grace_week_after_the_license_ends(): void
    {
        $this->trialEnded();
        Setting::put(['license_key' => $this->license(['plan' => 'pro', 'outlets' => 3, 'until' => today()->subDays(3)->format('Y-m-d')])]);
        $s = Plan::status();
        $this->assertSame(['pro', true, 3], [$s['plan'], $s['grace'], $s['outlets']]);

        Setting::put(['license_key' => $this->license(['until' => today()->subDays(8)->format('Y-m-d')])]);
        $this->assertSame('gratis', Plan::status()['plan']);
    }

    public function test_locked_pages_send_to_the_package_page_and_selling_still_works(): void
    {
        $this->trialEnded();
        $this->actingAs($this->owner);
        $this->get(route('kitchen.show'))->assertRedirect(route('plan.show', ['fitur' => 'kitchen']));
        $this->get(route('purchases.index'))->assertRedirect(route('plan.show', ['fitur' => 'purchases']));
        $this->getJson(route('pos.bills'))->assertForbidden();
        $this->get(route('plan.show', ['fitur' => 'kitchen']))->assertOk()->assertSee('Layar Dapur &amp; tiket dapur', false)->assertSee('Gratis');
        $this->get(route('dashboard'))->assertSee('Sekarang memakai paket Gratis');

        // Gratis still sells, and without tax/service (that is a Usaha feature).
        $menu = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 10000, 'track_stock' => false]);
        app(SaleService::class)->openShift($this->owner, $this->outlet->id, 0);
        $sale = app(SaleService::class)->checkout($this->owner, $this->outlet->id, ['items' => [['product_id' => $menu->id, 'qty' => 1]], 'payments' => [['method' => 'cash', 'amount' => 10000]]]);
        $this->assertSame([10000.0, 0.0], [$sale->total, $sale->tax]);

        // A recipe needs Usaha.
        $this->post(route('products.store'), ['name' => 'Kopi', 'type' => 'menu', 'unit_id' => 1, 'price' => 1, 'recipe' => [['ingredient_id' => $menu->id, 'qty' => 1, 'unit_id' => 1]]])
            ->assertSessionHasErrors();
    }

    public function test_pasting_a_license_unlocks_its_package(): void
    {
        $this->trialEnded();
        $this->actingAs($this->owner)->post(route('plan.license'), ['license' => $this->license(['domain' => 'lain.id'])])->assertSessionHasErrors('license');
        $this->post(route('plan.license'), ['license' => '  ' . $this->license() . "\n"])->assertRedirect(route('plan.show'));
        $this->assertSame(['usaha', 'license'], [Plan::status()['plan'], Plan::status()['source']]);
        $this->get(route('kitchen.show'))->assertOk();
        $this->get(route('transfers.index'))->assertRedirect(route('plan.show', ['fitur' => 'transfer'])); // Pro only
    }

    public function test_outlet_and_user_limits(): void
    {
        $this->trialEnded(); // Gratis: 1 outlet, 2 users
        $this->actingAs($this->owner);
        $this->post(route('outlets.store'), ['name' => 'Cabang 2', 'is_active' => 1])->assertSessionHasErrors('name');

        $role = ['role' => 'Kasir', 'outlet_id' => $this->outlet->id, 'is_active' => 1, 'password' => 'RahasiaKasir1', 'password_confirmation' => 'RahasiaKasir1'];
        $this->post(route('users.store'), ['name' => 'Rina', 'username' => 'rina'] + $role)->assertSessionHasNoErrors();
        $this->post(route('users.store'), ['name' => 'Tono', 'username' => 'tono'] + $role)->assertSessionHasErrors('username');

        // Over the limit after a downgrade (e.g. made during the trial): the newest staff account is paused.
        $tono = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $tono->assignRole('Kasir');
        $this->actingAs($tono)->get(route('pos.show'))->assertRedirect(route('login'));
        $this->assertGuest();
        $rina = User::where('username', 'rina')->first();
        $this->actingAs($rina)->get(route('pos.show'))->assertOk();

        // Extra outlets made during the trial: the newest is paused, its data kept.
        $second = Outlet::create(['name' => 'Cabang 2']);
        $this->assertSame([$this->outlet->id], $this->owner->fresh()->outletIds());
        $this->assertDatabaseHas('outlets', ['id' => $second->id, 'is_active' => true]);
    }

    public function test_demo_database_is_always_pro(): void
    {
        $this->trialEnded();
        Setting::put(['demo' => '1']);
        $this->assertSame(['pro', 'demo'], [Plan::status()['plan'], Plan::status()['source']]);
    }
}
