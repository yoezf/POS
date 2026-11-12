<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\QrisPayment;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\QrisException;
use App\Services\QrisService;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class QrisTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = 'https://api.kipay.biz.id/pay/qpg_pub_UJIKUNCI123';

    private Outlet $outlet;
    private User $kasir;
    private Product $menu;
    private SaleService $sales;
    private string $remote = 'pending';      // what the fake provider says about the charge
    private int $remoteRequested = 50000;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Cache::flush();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash'], 'qris_enabled' => '1', 'qris_link' => Crypt::encryptString(self::LINK)]);
        $this->outlet = Outlet::create(['name' => 'A']);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->menu = Product::create(['name' => 'Nasi', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 50000, 'track_stock' => false]);
        $this->sales = app(SaleService::class);
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);

        $trx = fn (string $status, int $requested) => [
            'trx_id' => 'SBX-20260101-ABC123', 'mode' => 'sandbox', 'requested_amount' => $requested, 'unique_code' => 215, 'amount' => $requested + 215,
            'fee_amount' => 572, 'fee_bearer' => 'merchant', 'status' => $status, 'provider' => $status === 'paid' ? 'gopay' : null,
            'qr_payload' => '0002...', 'created_at' => '2026-01-01 10:00:00', 'expires_at' => '2026-01-01 10:15:00',
        ];
        Http::fake([
            '*/transactions/TES-TIDAK-ADA' => Http::response(['error' => 'Transaksi tidak ditemukan.'], 404),
            '*/qr.png' => Http::response('PNGDATA', 200, ['Content-Type' => 'image/png']),
            '*/simulate' => fn () => Http::response($trx('paid', $this->remoteRequested), 200),
            '*/transactions/SBX-20260101-ABC123' => fn () => Http::response($trx($this->remote, $this->remoteRequested), 200),
            '*/transactions' => fn (Request $r) => Http::response($trx('pending', (int) $r['amount']), 201),
        ]);
    }

    private function charge(int $amount = 50000): QrisPayment
    {
        $this->remoteRequested = $amount;
        return app(QrisService::class)->create($this->kasir, $this->outlet->id, $amount, 'uji');
    }

    private function pay(?QrisPayment $q, int $amount = 50000, array $extra = [])
    {
        return $this->sales->checkout($this->kasir, $this->outlet->id, $extra + [
            'items' => [['product_id' => $this->menu->id, 'qty' => 1]], 'qris_id' => $q?->id,
            'payments' => [['method' => 'qris_dinamis', 'amount' => $amount]],
        ]);
    }

    private function refused(callable $do, string $needle): void
    {
        try {
            $do();
            $this->fail('Expected a refusal containing: ' . $needle);
        } catch (ValidationException $e) {
            $this->assertStringContainsString($needle, implode(' ', $e->errors()['payments'] ?? []));
        }
    }

    public function test_the_pasted_link_is_understood_and_only_https_links_count(): void
    {
        $this->assertSame(['base' => 'https://api.kipay.biz.id', 'key' => 'qpg_pub_UJIKUNCI123'], QrisService::parse(self::LINK));
        $this->assertSame('qpg_pub_X-y_1', QrisService::parse('https://api.kipay.biz.id/api/pay/qpg_pub_X-y_1/')['key']);
        $this->assertNull(QrisService::parse('http://api.kipay.biz.id/pay/qpg_pub_X'));
        $this->assertNull(QrisService::parse('https://api.kipay.biz.id/pay/abc'));
        $this->assertNull(QrisService::parse('kunci-saja'));
    }

    public function test_a_charge_is_created_with_the_exact_amount_and_the_key_stays_on_the_server(): void
    {
        $this->actingAs($this->kasir);
        $r = $this->postJson(route('qris.create'), ['amount' => 50000, 'outlet' => $this->outlet->id])->assertOk()
            ->assertJsonPath('requested_amount', 50000)->assertJsonPath('amount', 50215)->assertJsonPath('unique_code', 215)->assertJsonPath('status', 'pending');
        $this->assertStringNotContainsString('UJIKUNCI123', $r->getContent());

        Http::assertSent(fn (Request $q) => str_contains($q->url(), '/api/pay/qpg_pub_UJIKUNCI123/transactions') && $q['amount'] === 50000);
        $id = $r->json('id');
        $this->get(route('qris.image', $id))->assertOk()->assertHeader('content-type', 'image/png');
        $this->postJson(route('qris.create'), ['amount' => 0])->assertStatus(422);
        $this->postJson(route('qris.create'), ['amount' => 100.5])->assertStatus(422);
    }

    public function test_it_is_paid_only_when_the_provider_says_so_about_this_exact_charge(): void
    {
        $q = $this->charge();
        $this->actingAs($this->kasir)->getJson(route('qris.status', $q->id))->assertJsonPath('status', 'pending');

        $this->remote = 'paid';
        $this->remoteRequested = 99999;                      // the provider's record disagrees with ours
        Cache::flush();
        $this->getJson(route('qris.status', $q->id))->assertJsonPath('status', 'pending');

        $this->remoteRequested = 50000;
        Cache::flush();
        $this->getJson(route('qris.status', $q->id))->assertJsonPath('status', 'paid')->assertJsonPath('seconds_left', 0);
        $this->assertSame('gopay', $q->fresh()->provider);
    }

    public function test_a_sale_needs_a_paid_unused_charge_for_the_same_amount_at_its_outlet(): void
    {
        $this->refused(fn () => $this->pay(null), 'belum diterima');

        $q = $this->charge();
        $this->refused(fn () => $this->pay($q), 'belum diterima');                      // still pending

        $this->remote = 'paid';
        app(QrisService::class)->refresh($q);
        $other = Outlet::create(['name' => 'B']);
        $q2 = QrisPayment::create(['outlet_id' => $other->id, 'trx_id' => 'X', 'requested_amount' => 50000, 'amount' => 50215, 'status' => 'paid', 'expires_at' => now()->addMinutes(5)]);
        $this->refused(fn () => $this->pay($q2), 'belum diterima');                      // another outlet's charge

        $q->update(['requested_amount' => 40000]);                                        // the charge the customer paid was for another amount
        $this->refused(fn () => $this->pay($q), 'Nominal QRIS tidak sama');
        $q->update(['requested_amount' => 50000]);

        $sale = $this->pay($q);
        $this->assertSame('paid', $sale->status);
        $this->assertSame($sale->id, $q->fresh()->sale_id);
        $this->assertSame([['qris_dinamis', 50000.0]], $sale->payments->map(fn ($p) => [$p->method, $p->amount])->all());   // the bill, not the unique code

        $this->refused(fn () => $this->pay($q), 'sudah dipakai');                       // one charge, one sale
    }

    public function test_the_method_is_offered_only_while_it_is_set_up_and_switched_on(): void
    {
        $this->assertContains('qris_dinamis', Setting::paymentMethods());
        Setting::put(['qris_enabled' => '0']);
        $this->assertNotContains('qris_dinamis', Setting::paymentMethods());
        Setting::put(['qris_enabled' => '1', 'qris_link' => '']);
        $this->assertNotContains('qris_dinamis', Setting::paymentMethods());
    }

    public function test_simulation_works_only_for_sandbox_charges(): void
    {
        $q = $this->charge();
        $this->assertSame('paid', app(QrisService::class)->simulate($q)->status);

        $live = QrisPayment::create(['outlet_id' => $this->outlet->id, 'trx_id' => 'QRIS-1', 'mode' => 'production', 'requested_amount' => 1000, 'amount' => 1100, 'expires_at' => now()->addMinutes(5)]);
        $this->expectException(QrisException::class);
        app(QrisService::class)->simulate($live);
    }

    public function test_the_owner_pastes_the_link_in_settings_and_must_accept_the_risk(): void
    {
        $owner = User::factory()->create();
        $owner->assignRole('Pemilik');
        Setting::put(['qris_enabled' => '0', 'qris_link' => '']);
        $form = ['business_name' => 'Kedai', 'payment_methods' => ['cash'], 'receipt_paper' => '58', 'qris_form' => 1];
        $this->actingAs($owner);

        $this->put(route('settings.update'), $form + ['qris_link' => 'bukan-tautan'])->assertSessionHasErrors('qris_link');
        $this->put(route('settings.update'), $form + ['qris_enabled' => 1])->assertSessionHasErrors('qris_link');
        $this->put(route('settings.update'), $form + ['qris_enabled' => 1, 'qris_link' => self::LINK])->assertSessionHasErrors('qris_consent');
        $this->assertSame('0', Setting::get('qris_enabled'));

        $this->put(route('settings.update'), $form + ['qris_enabled' => 1, 'qris_consent' => 1, 'qris_link' => self::LINK])->assertSessionHasNoErrors();
        $this->assertSame('1', Setting::get('qris_enabled'));
        $this->assertStringNotContainsString('UJIKUNCI123', (string) Setting::get('qris_link'));

        $this->post(route('settings.qris-test'))->assertRedirect()->assertSessionHas('ok', 'Tautan valid: penyedia mengenali proyek Anda.');
        $this->get(route('settings.edit'))->assertOk()->assertDontSee('UJIKUNCI123');
    }
}
