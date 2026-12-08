<?php

namespace Tests\Feature;

use App\Models\PlatformAdmin;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Backup;
use App\Support\Plan;
use App\Support\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiTenantTest extends TestCase
{
    private string $directory;

    private array $cookiesByHost = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = sys_get_temp_dir().'/pos-test-'.Str::uuid();
        File::ensureDirectoryExists($this->directory);
        $this->app->useStoragePath($this->directory.'/storage');
        config([
            'tenancy.enabled' => true,
            'tenancy.domain' => 'pos.example.test',
            'tenancy.origin' => 'https://admin.pos.example.test',
            'tenancy.sqlite_path' => $this->directory.'/databases',
            'pos.backup.path' => $this->directory.'/backups',
        ]);

        $this->artisan('platform:install')->assertSuccessful();
    }

    protected function tearDown(): void
    {
        DB::purge(Tenancy::CONNECTION);
        File::deleteDirectory($this->directory);

        parent::tearDown();
    }

    public function test_platform_provisions_two_independent_businesses_and_controls_their_plans(): void
    {
        PlatformAdmin::create(['username' => 'pengelola', 'password' => 'Pusat-kuat-1234']);

        $this->browse('GET', 'https://unknown.pos.example.test/login')->assertNotFound();
        $this->browse('GET', $this->platform('/pusat'))->assertRedirect($this->platform('/pusat/masuk'));
        $this->browse('GET', $this->platform('/login'))->assertNotFound();
        $this->browse('POST', $this->platform('/pusat/masuk'), [
            'username' => 'pengelola', 'password' => 'Pusat-kuat-1234',
        ])->assertRedirect($this->platform('/pusat'));

        $alpha = $this->createBusiness('alpha', 'Warung Alpha', 'pro');
        $beta = $this->createBusiness('beta', 'Kedai Beta', 'gratis');
        $this->browse('GET', $this->platform('/pusat?q=Alpha'))->assertOk()->assertSee('Warung Alpha')->assertDontSee('Kedai Beta');
        $this->browse('GET', $alpha->url().'/pusat')->assertNotFound();
        $this->browse('GET', $alpha->url().'/login')->assertOk()->assertSee('Warung Alpha')->assertDontSee('Kedai Beta');
        $this->browse('GET', $beta->url().'/login')->assertOk()->assertSee('Kedai Beta')->assertDontSee('Warung Alpha');
        $this->browse('GET', $this->platform('/pusat'))->assertOk()->assertSee('Warung Alpha');

        Tenancy::run($alpha, function () {
            $this->assertSame('pro', Plan::status()['plan']);
            $this->assertSame(3, Plan::status()['outlets']);
            $this->assertTrue(User::firstOrFail()->hasRole('Pemilik'));
            Product::create(['name' => 'Produk khusus Alpha', 'price' => 5000, 'unit_id' => 1, 'track_stock' => false]);
            Storage::disk('public')->put('logos/alpha.jpg', 'alpha-image');
            $this->assertFileExists(Backup::create());
        });

        Tenancy::run($beta, function () {
            $this->assertSame('gratis', Plan::status()['plan']);
            $this->assertSame('Kedai Beta', Setting::get('business_name'));
            $this->assertSame(1, User::firstOrFail()->id);
            $this->assertFalse(Product::exists());
            $this->assertSame([], Backup::list());
            $this->assertFalse(Storage::disk('public')->exists('logos/alpha.jpg'));
        });

        $this->browse('GET', $alpha->url().'/media-umkm/logos/alpha.jpg')->assertOk()->assertStreamedContent('alpha-image');
        $this->browse('GET', $beta->url().'/media-umkm/logos/alpha.jpg')->assertNotFound();
        $this->browse('POST', $beta->url().'/login', ['username' => 'pemilik', 'password' => 'Pemilik-alpha-1234'])
            ->assertRedirect();
        $this->browse('GET', $beta->url().'/kasir')->assertRedirect($beta->url().'/login');
        $this->browse('POST', $alpha->url().'/login', ['username' => 'pemilik', 'password' => 'Pemilik-alpha-1234'])
            ->assertRedirect();
        $this->browse('GET', $alpha->url().'/paket')->assertOk()->assertSee('admin pusat')->assertDontSee('Pasang kode lisensi');
        $this->browse('POST', $alpha->url().'/paket/lisensi', ['license' => 'POS1.contoh.contoh'])->assertForbidden();

        $this->browse('POST', $alpha->url().'/kasir/shift', ['outlet' => 1, 'opening_cash' => 0])->assertOk();
        $this->browse('POST', $alpha->url().'/kasir/bayar', [
            'outlet' => 1,
            'client_uuid' => (string) Str::uuid(),
            'items' => [['product_id' => 1, 'qty' => 1]],
            'payments' => [['method' => 'cash', 'amount' => 10000]],
        ])->assertOk()->assertJson(['total' => 5000, 'change' => 5000]);
        $sale = Tenancy::run($alpha, fn () => Sale::firstOrFail());
        $this->browse('GET', $alpha->url().'/struk/'.$sale->id)->assertOk()->assertSee('Produk khusus Alpha');
        $this->browse('POST', $beta->url().'/login', ['username' => 'pemilik', 'password' => 'Pemilik-beta-1234'])->assertRedirect();
        $this->browse('GET', $beta->url().'/struk/'.$sale->id)->assertNotFound();
        Tenancy::run($beta, fn () => $this->assertFalse(Sale::exists()));

        $this->browse('PATCH', $this->platform('/pusat/umkm/'.$beta->id), [
            'name' => 'Kedai Beta', 'plan' => 'usaha', 'plan_until' => today()->subDay()->toDateString(),
        ])->assertRedirect();
        Tenancy::run($beta->fresh(), function () {
            $this->assertSame('gratis', Plan::status()['plan']);
            $this->assertTrue(Plan::status()['expired']);
        });

        $this->browse('POST', $this->platform('/pusat/umkm/'.$alpha->id.'/akses'), ['status' => 'suspended'])->assertRedirect();
        $this->browse('GET', $alpha->url().'/login')->assertServiceUnavailable();
        $this->browse('GET', $beta->url().'/paket')->assertOk();
        $this->browse('POST', $this->platform('/pusat/umkm/'.$alpha->id.'/akses'), ['status' => 'active'])->assertRedirect();
        $this->browse('GET', $alpha->url().'/paket')->assertOk();

        $this->browse('PATCH', $this->platform('/pusat/umkm/'.$beta->id), [
            'name' => 'Kedai Beta', 'plan' => 'pro', 'plan_until' => today()->addMonth()->toDateString(), 'outlet_limit' => 7,
        ])->assertRedirect();
        Tenancy::run($beta->fresh(), fn () => $this->assertSame(7, Plan::status()['outlets']));

        $this->artisan('umkm:run', ['task' => 'migrate'])->assertSuccessful();
        $this->artisan('umkm:run', ['task' => 'backup', '--umkm' => 'beta'])->assertSuccessful();
        Tenancy::run($beta->fresh(), fn () => $this->assertCount(1, Backup::list()));
        $this->assertSame('sqlite', DB::getDefaultConnection());
    }

    private function browse(string $method, string $url, array $input = [])
    {
        $host = parse_url($url, PHP_URL_HOST);
        $response = $this->call($method, $url, $input, $this->cookiesByHost[$host] ?? []);
        foreach ($response->headers->getCookies() as $cookie) {
            $this->assertSame(null, $cookie->getDomain());
            $this->cookiesByHost[$host][$cookie->getName()] = $cookie->getValue();
        }

        return $response;
    }

    private function platform(string $path): string
    {
        return config('tenancy.origin').$path;
    }

    private function createBusiness(string $slug, string $name, string $plan): Tenant
    {
        $this->browse('POST', $this->platform('/pusat/umkm'), [
            'name' => $name, 'slug' => $slug, 'plan' => $plan,
            'plan_until' => today()->addMonth()->toDateString(), 'outlet_limit' => 3,
            'owner' => 'pemilik', 'password' => 'Pemilik-'.$slug.'-1234',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $tenant = Tenant::where('slug', $slug)->sole();
        $this->assertSame('active', $tenant->status);

        return $tenant;
    }
}
