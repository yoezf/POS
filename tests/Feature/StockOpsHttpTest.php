<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\StockCount;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Models\Unit;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The Phase 5 pages open and their forms post, as a Gudang user. */
class StockOpsHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_gudang_pages_and_forms(): void
    {
        (new RolesSeeder())->run();
        $a = Outlet::create(['name' => 'Gudang Pusat']);
        $b = Outlet::create(['name' => 'Outlet Dago']);
        $gudang = User::factory()->create(['outlet_id' => $a->id]);
        $gudang->assignRole('Gudang');
        $kg = Unit::where('name', 'Kg')->value('id');
        $gram = Unit::where('name', 'Gram')->value('id');
        $gula = Product::create(['name' => 'Gula', 'type' => 'bahan', 'unit_id' => $kg, 'cost' => 14000]);
        $sup = Supplier::create(['name' => 'Toko Sumber Rejeki']);
        $qty = fn (Outlet $o) => (float) Stock::where(['outlet_id' => $o->id, 'product_id' => $gula->id])->value('qty');

        $this->actingAs($gudang);
        foreach (['suppliers.index', 'purchases.index', 'purchases.create', 'transfers.index', 'transfers.create', 'counts.index', 'counts.create', 'wastes.index'] as $r) {
            $this->get(route($r))->assertOk();
        }

        $this->post(route('suppliers.store'), ['name' => 'Pasar Kosambi'])->assertRedirect();
        $this->assertDatabaseHas('suppliers', ['name' => 'Pasar Kosambi', 'is_active' => true]);

        $this->post(route('purchases.store'), [
            'outlet' => $a->id, 'supplier_id' => $sup->id, 'purchased_on' => now()->format('Y-m-d'),
            'lines' => [['product_id' => $gula->id, 'qty' => 2000, 'unit_id' => $gram, 'price' => 15]],
        ])->assertRedirect();
        $purchase = Purchase::first();
        $this->get(route('purchases.show', $purchase))->assertOk()->assertSee('Gula');
        $this->assertEqualsWithDelta(2, $qty($a), 1e-6);

        $this->post(route('transfers.store'), ['outlet' => $a->id, 'to_outlet_id' => $b->id, 'lines' => [['product_id' => $gula->id, 'qty' => 0.5]]])->assertRedirect();
        $transfer = Transfer::first();
        $this->get(route('transfers.show', $transfer))->assertOk()->assertSee('Batalkan transfer')->assertDontSee('Terima barang');
        $this->assertEqualsWithDelta(1.5, $qty($a), 1e-6);

        $this->post(route('wastes.store'), ['outlet' => $a->id, 'product_id' => $gula->id, 'qty' => 100, 'unit_id' => $gram, 'reason' => 'tumpah'])
            ->assertRedirect(route('wastes.index', ['outlet' => $a->id]));
        $this->assertEqualsWithDelta(1.4, $qty($a), 1e-6);

        // Blind count: the form never shows the system quantity.
        $this->get(route('counts.create'))->assertSee('name="counted['.$gula->id.']" type="number" step="any" min="0" inputmode="decimal" value=""', false)->assertDontSee('1,4');
        $this->post(route('counts.store'), ['outlet' => $a->id, 'counted' => [$gula->id => 1]])->assertRedirect();
        $this->get(route('counts.show', StockCount::first()))->assertOk()->assertSee('-0,4');
        $this->assertEqualsWithDelta(1, $qty($a), 1e-6);

        // Receiving side.
        $staffB = User::factory()->create(['outlet_id' => $b->id]);
        $staffB->assignRole('Gudang');
        $this->actingAs($staffB)->get(route('transfers.show', $transfer))->assertOk()->assertSee('Terima barang');
        $this->post(route('transfers.receive', $transfer), ['received' => [$transfer->items->first()->id => 0.5]])->assertRedirect();
        $this->assertEqualsWithDelta(0.5, $qty($b), 1e-6);
        $this->get(route('purchases.show', $purchase))->assertNotFound();
    }

    public function test_kasir_cannot_open_stock_operations(): void
    {
        (new RolesSeeder())->run();
        $kasir = User::factory()->create(['outlet_id' => Outlet::create(['name' => 'A'])->id]);
        $kasir->assignRole('Kasir');
        $this->actingAs($kasir)->get(route('purchases.index'))->assertForbidden();
        $this->get(route('counts.index'))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Barang keluar');
    }
}
