<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Support\Barcode;
use App\Support\BarcodeImage;
use App\Services\ProductImport;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BarcodeLabelTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        $this->outlet = Outlet::create(['name' => 'A']);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');
    }

    private function menu(string $name, ?string $barcode = null, float $price = 5000): Product
    {
        return Product::create(['name' => $name, 'barcode' => $barcode, 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => $price, 'track_stock' => false]);
    }

    private function upload(string $csv)
    {
        return $this->actingAs($this->admin)->post(route('products.import.store'), ['file' => UploadedFile::fake()->createWithContent('produk.csv', $csv), 'outlet' => $this->outlet->id]);
    }

    public function test_the_image_is_an_ean13_for_a_real_one_and_code128_for_a_shop_code(): void
    {
        $ean = BarcodeImage::svg('8999999012342');
        $own = BarcodeImage::svg('KOPI-01');
        $this->assertStringStartsWith('<?xml', $ean);
        $this->assertStringContainsString('<svg', $ean);
        $this->assertStringContainsString('<svg', $own);
        $this->assertNotSame($ean, $own);
    }

    public function test_codes_are_made_only_for_chosen_products_without_one(): void
    {
        $has = $this->menu('Air Mineral', '8999999012342');
        $none = $this->menu('Teh');
        $skip = $this->menu('Kopi');

        $this->actingAs($this->admin)->post(route('products.labels.make'), ['copies' => [$has->id => 1, $none->id => 1]])->assertRedirect()->assertSessionHas('ok', '1 barcode dibuat.');
        $this->assertSame('8999999012342', $has->fresh()->barcode);
        $this->assertTrue(Barcode::validEan13($none->fresh()->barcode));
        $this->assertNull($skip->fresh()->barcode);
        $this->post(route('products.labels.make'), ['copies' => [$has->id => 1]])->assertSessionHas('warn');
    }

    public function test_the_print_page_has_one_label_per_copy_and_only_for_products_with_a_barcode(): void
    {
        $a = $this->menu('Air Mineral', '8999999012342', 5000);
        $b = $this->menu('Teh Botol', '8999999055554', 7500);
        $c = $this->menu('Tanpa Kode');

        $this->actingAs($this->admin)->get(route('products.labels'))->assertOk()->assertSee('Air Mineral')->assertSee('belum punya barcode');

        $html = $this->post(route('products.labels.print'), ['copies' => [$a->id => 3, $b->id => 1, $c->id => 2], 'layout' => 'a4', 'harga' => 1])->assertOk()->getContent();
        $this->assertSame(4, substr_count($html, 'class="label"'));
        $this->assertSame(4, substr_count($html, '<svg'));
        $this->assertStringContainsString('Rp7.500', $html);
        $this->assertStringNotContainsString('Tanpa Kode', $html);

        $small = $this->post(route('products.labels.print'), ['copies' => [$a->id => 1], 'layout' => 'kecil'])->getContent();
        $this->assertStringContainsString('50mm 30mm', $small);
        $this->assertStringNotContainsString('Rp5.000', $small);        // no price unless asked

        $this->post(route('products.labels.print'), ['copies' => [$c->id => 2], 'layout' => 'a4'])->assertRedirect(route('products.labels'))->assertSessionHas('warn');
        $d = $this->menu('Kopi', '8999999099995');
        $e = $this->menu('Roti', 'ROTI-01');
        $this->post(route('products.labels.print'), ['copies' => [$a->id => 100, $b->id => 100, $d->id => 100, $e->id => 100], 'layout' => 'a4'])->assertSessionHas('warn');   // 400 > 300 in one go
    }

    public function test_only_product_managers_reach_the_label_pages(): void
    {
        $p = $this->menu('Air Mineral', '8999999012342');
        $this->actingAs($this->kasir)->get(route('products.labels'))->assertForbidden();
        $this->post(route('products.labels.print'), ['copies' => [$p->id => 1], 'layout' => 'a4'])->assertForbidden();
        $this->post(route('products.labels.make'), ['copies' => [$p->id => 1]])->assertForbidden();
    }

    public function test_the_import_reads_the_barcode_column_and_guards_it(): void
    {
        $head = "nama,satuan,barcode\n";
        $this->upload($head . "Air Mineral,Pcs,8999999012342\nKopi Lokal,Pcs,KOPI-01\n")->assertRedirect(route('products.index'));
        $this->assertSame(['8999999012342', 'KOPI-01'], Product::orderBy('id')->pluck('barcode')->all());

        $this->upload($head . "Teh,Pcs,8999999012345\n")->assertSessionHas('importErrors');                   // 13 digits, wrong check digit
        $this->upload($head . "Teh,Pcs,8999999012342\n")->assertSessionHas('importErrors');                   // another product's barcode
        $this->upload($head . "Teh,Pcs,ABC\nRoti,Pcs,abc\n")->assertSessionHas('importErrors');                // twice in the file
        $this->upload($head . "Teh,Pcs,a#b\n")->assertSessionHas('importErrors');                             // not a barcode
        $this->assertSame(0, Product::where('name', 'Teh')->count());                                    // nothing was half-saved

        $this->upload($head . "air mineral,Pcs,8999999012342\n")->assertSessionHas('ok');               // the same product keeps its own
        $this->upload("nama,satuan\nAir Mineral,Pcs\n")->assertSessionHas('ok');                         // an empty/missing cell does not erase it
        $this->assertSame('8999999012342', Product::where('name', 'Air Mineral')->value('barcode'));
        $this->assertContains('barcode', ProductImport::COLUMNS);
    }
}
