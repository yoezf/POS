<?php

namespace Tests\Feature;

use App\Models\KitchenTicket;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kitchen tickets: what is sent when, only new items, and the Layar Dapur endpoints. */
class KitchenTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $kasir;
    private SaleService $sales;
    private Product $nasi;
    private Product $telur;
    private Product $kerupuk;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['payment_methods' => ['cash']]);
        $this->outlet = Outlet::create(['name' => 'Outlet A']);
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
        $this->sales = app(SaleService::class);
        $this->sales->openShift($this->kasir, $this->outlet->id, 0);

        $this->nasi = Product::create(['name' => 'Nasi Goreng', 'type' => 'menu', 'unit_id' => 1, 'price' => 20000, 'track_stock' => false]);
        $this->telur = Product::create(['name' => '+ Telur', 'type' => 'topping', 'unit_id' => 1, 'price' => 5000, 'track_stock' => false]);
        $this->kerupuk = Product::create(['name' => 'Kerupuk', 'type' => 'menu', 'unit_id' => 1, 'price' => 2000, 'track_stock' => false, 'to_kitchen' => false]);
        $this->nasi->toppings()->attach($this->telur->id);
    }

    private function nasi(int $qty, string $note = 'pedas'): array
    {
        return ['product_id' => $this->nasi->id, 'qty' => $qty, 'note' => $note, 'toppings' => [['product_id' => $this->telur->id, 'qty' => 1]]];
    }

    public function test_a_paid_sale_sends_its_kitchen_items_only(): void
    {
        $this->sales->checkout($this->kasir, $this->outlet->id, [
            'items' => [$this->nasi(2), ['product_id' => $this->kerupuk->id, 'qty' => 3]],
            'payments' => [['method' => 'cash', 'amount' => 100000]],
        ]);

        $ticket = KitchenTicket::sole();
        $this->assertCount(1, $ticket->items, 'Kerupuk is not for the kitchen.');
        $this->assertSame(['qty' => 2, 'name' => 'Nasi Goreng', 'note' => 'pedas', 'toppings' => ['Telur']], $ticket->items[0]);
        $this->assertStringStartsWith('INV-', $ticket->label);
    }

    public function test_an_open_bill_sends_now_and_later_only_what_is_new(): void
    {
        $bill = $this->sales->saveOpenBill($this->kasir, $this->outlet->id, ['label' => 'Meja 3', 'items' => [$this->nasi(1)]]);
        $this->assertSame(1, KitchenTicket::count());
        $this->assertSame('Meja 3', KitchenTicket::first()->label);

        // One more of the same, and one without telur: only these two go.
        $this->sales->saveOpenBill($this->kasir, $this->outlet->id, ['sale_id' => $bill->id, 'label' => 'Meja 3', 'items' => [
            $this->nasi(2), ['product_id' => $this->nasi->id, 'qty' => 1, 'note' => 'tanpa telur'],
        ]]);
        $second = KitchenTicket::latest('id')->first();
        $this->assertSame(2, KitchenTicket::count());
        $this->assertEqualsCanonicalizing([[1, 'pedas'], [1, 'tanpa telur']], collect($second->items)->map(fn ($i) => [$i['qty'], $i['note']])->all());

        // Paying the bill as it is sends nothing again.
        $this->sales->checkout($this->kasir, $this->outlet->id, ['sale_id' => $bill->id, 'items' => [
            $this->nasi(2), ['product_id' => $this->nasi->id, 'qty' => 1, 'note' => 'tanpa telur'],
        ], 'payments' => [['method' => 'cash', 'amount' => 100000]]]);
        $this->assertSame(2, KitchenTicket::count());
    }

    public function test_layar_dapur_lists_marks_ready_and_undoes(): void
    {
        $this->sales->checkout($this->kasir, $this->outlet->id, ['items' => [$this->nasi(1)], 'payments' => [['method' => 'cash', 'amount' => 30000]]]);
        $ticket = KitchenTicket::sole();
        $dapur = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $dapur->assignRole('Dapur');

        $this->actingAs($dapur)->get('/dapur')->assertOk();
        $this->getJson('/dapur/data?outlet=' . $this->outlet->id)->assertOk()->assertJsonPath('waiting.0.id', $ticket->id);

        $this->postJson("/dapur/{$ticket->id}/siap", ['ready' => true])->assertOk();
        $this->assertNotNull($ticket->fresh()->ready_at);
        $this->getJson('/dapur/data?outlet=' . $this->outlet->id)->assertJsonCount(0, 'waiting')->assertJsonPath('ready.0.id', $ticket->id);

        $this->postJson("/dapur/{$ticket->id}/siap", ['ready' => false])->assertOk();
        $this->assertNull($ticket->fresh()->ready_at);
        $this->get("/dapur/{$ticket->id}/tiket")->assertOk()->assertSee('NASI GORENG')->assertDontSee('20.000');
    }

    public function test_kitchen_is_closed_to_others_and_other_outlets(): void
    {
        $gudang = User::factory()->create();
        $gudang->assignRole('Gudang');
        $this->actingAs($gudang)->get('/dapur')->assertForbidden();

        $other = Outlet::create(['name' => 'Outlet B']);
        $dapur = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $dapur->assignRole('Dapur');
        $this->actingAs($dapur)->getJson('/dapur/data?outlet=' . $other->id)->assertForbidden();
    }
}
