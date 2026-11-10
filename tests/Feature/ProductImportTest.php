<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Services\ProductImport;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        $this->outlet = Outlet::create(['name' => 'Outlet Dago']);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->admin->assignRole('Admin');
    }

    private function upload(string $csv)
    {
        return $this->actingAs($this->admin)->post(route('products.import.store'), [
            'file' => UploadedFile::fake()->createWithContent('produk.csv', $csv),
            'outlet' => $this->outlet->id,
        ]);
    }

    public function test_numbers_in_indonesian_and_english_style(): void
    {
        $this->assertSame(15000.0, ProductImport::number('15.000'));
        $this->assertSame(15000.0, ProductImport::number('Rp 15.000'));
        $this->assertSame(1500000.0, ProductImport::number('1.500.000'));
        $this->assertSame(2.5, ProductImport::number('2,5'));
        $this->assertSame(2.5, ProductImport::number('2.5'));
        $this->assertSame(15000.5, ProductImport::number('15.000,5'));
        $this->assertSame(15000.5, ProductImport::number('15,000.5'));
        $this->assertNull(ProductImport::number(''));
        $this->assertFalse(ProductImport::number('lima ribu'));
    }

    public function test_the_template_imports_as_is(): void
    {
        $template = $this->actingAs($this->admin)->get(route('products.import.template'))->streamedContent();
        $this->upload($template)->assertRedirect(route('products.index'))->assertSessionHas('ok');

        $this->assertSame(5, Product::count());
        $kopi = Product::where('name', 'Es Kopi Susu')->first();
        $this->assertSame('KS01', $kopi->sku);
        $this->assertSame(18000.0, $kopi->price);
        $this->assertFalse($kopi->track_stock);
        $this->assertSame('Kopi', $kopi->category->name);
        $aren = Product::where('name', 'Gula Aren')->first();
        $this->assertSame(0.0, $aren->price);
        $this->assertEqualsWithDelta(2.5, (float) Stock::where(['outlet_id' => $this->outlet->id, 'product_id' => $aren->id])->value('qty'), 1e-6);
        $this->assertFalse(Product::where('name', 'Air Mineral')->first()->to_kitchen);
    }

    public function test_reimport_updates_by_name_and_never_resets_stock(): void
    {
        $this->upload("nama,satuan,harga_jual,stok_awal\nAir Mineral,Pcs,5000,48\n")->assertRedirect(route('products.index'));
        $this->upload("nama,satuan,harga_jual,stok_awal\nair mineral,Pcs,6000,0\n")->assertSessionHas('ok', fn ($m) => str_contains($m, '1 diperbarui'));

        $p = Product::sole();
        $this->assertSame(6000.0, $p->price);
        $this->assertSame('air mineral', $p->name); // the file's spelling wins
        $this->assertEqualsWithDelta(48, (float) Stock::where('product_id', $p->id)->value('qty'), 1e-6);
    }

    public function test_one_bad_row_saves_nothing(): void
    {
        $csv = "nama;jenis;satuan;harga_jual\nTeh;menu;Cup;8000\n;menu;Cup;1\nKopi;minuman;Cup;9000\nRoti;menu;Bungkus;abc\nTeh;menu;Cup;8000\n";
        $this->upload($csv)->assertRedirect()->assertSessionHas('importErrors', function ($errors) {
            $all = implode("\n", $errors);
            return str_contains($all, 'Baris 3: nama kosong')
                && str_contains($all, 'Baris 4: jenis "minuman"')
                && str_contains($all, 'Baris 5: "harga_jual" harus angka')
                && str_contains($all, 'Baris 5: satuan "Bungkus"')
                && str_contains($all, 'Baris 6: produk yang sama sudah ada di baris 2');
        });
        $this->assertSame(0, Product::count());
        $this->assertSame(0, Category::count());
    }

    public function test_kasir_cannot_import(): void
    {
        $kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $kasir->assignRole('Kasir');
        $this->actingAs($kasir)->get(route('products.import'))->assertForbidden();
    }
}
