<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPhotoTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Storage::fake('public');
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash']]);
        $this->admin = User::factory()->create(['outlet_id' => Outlet::create(['name' => 'A'])->id]);
        $this->admin->assignRole('Admin');
        $this->actingAs($this->admin);
    }

    private function form(array $extra = []): array
    {
        return $extra + ['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 8000, 'is_active' => 1];
    }

    public function test_upload_is_shrunk_to_a_jpeg_and_shown(): void
    {
        $this->post(route('products.store'), $this->form(['photo' => UploadedFile::fake()->image('besar.png', 3000, 2000)]))->assertRedirect();
        $p = Product::sole();
        $this->assertStringStartsWith('products/', $p->image);
        $this->assertStringEndsWith('.jpg', $p->image);
        Storage::disk('public')->assertExists($p->image);

        [$w, $h, $type] = getimagesizefromstring(Storage::disk('public')->get($p->image));
        $this->assertSame(IMAGETYPE_JPEG, $type);
        $this->assertSame(640, max($w, $h), 'Long side is 640 px.');
        $this->assertEqualsWithDelta(1.5, $w / $h, 0.02, 'Proportions are kept.');

        $this->assertSame('/storage/' . $p->image, $p->imageUrl());
        $this->get(route('products.index'))->assertSee('/storage/' . $p->image, false);
        $this->get(route('products.edit', $p))->assertSee('enctype="multipart/form-data"', false)->assertSee('Hapus foto');
    }

    public function test_replacing_and_removing_delete_the_old_file(): void
    {
        $this->post(route('products.store'), $this->form(['photo' => UploadedFile::fake()->image('a.jpg', 800, 800)]));
        $p = Product::sole();
        $first = $p->image;

        $this->put(route('products.update', $p), $this->form(['photo' => UploadedFile::fake()->image('b.jpg', 400, 300)]))->assertSessionHasNoErrors();
        $second = $p->fresh()->image;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->put(route('products.update', $p), $this->form(['name' => 'Es Teh Manis']))->assertSessionHasNoErrors();
        $this->assertSame($second, $p->fresh()->image, 'Saving without a new photo keeps the old one.');

        $this->put(route('products.update', $p), $this->form(['remove_photo' => 1]));
        $this->assertNull($p->fresh()->image);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_only_real_images_are_accepted(): void
    {
        $this->post(route('products.store'), $this->form(['photo' => UploadedFile::fake()->create('menu.pdf', 20, 'application/pdf')]))->assertSessionHasErrors('photo');
        $this->post(route('products.store'), $this->form(['photo' => UploadedFile::fake()->createWithContent('palsu.jpg', '<?php echo 1;')]))->assertSessionHasErrors('photo');
        $this->post(route('products.store'), $this->form(['photo' => UploadedFile::fake()->image('terlalu-besar.jpg')->size(7000)]))->assertSessionHasErrors('photo');
        $this->assertSame(0, Product::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_kasir_catalog_carries_the_photo_or_null(): void
    {
        $cat = Category::create(['name' => 'Minuman']);
        $with = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => 1, 'price' => 6000, 'category_id' => $cat->id, 'image' => 'products/x.jpg']);
        $without = Product::create(['name' => 'Kopi', 'type' => 'menu', 'unit_id' => 1, 'price' => 9000, 'category_id' => $cat->id]);

        $items = collect($this->getJson(route('pos.catalog'))->assertOk()->json('products'))->keyBy('name');
        $this->assertSame('/storage/products/x.jpg', $items['Es Teh']['image']);
        $this->assertNull($items['Kopi']['image']);
    }
}
