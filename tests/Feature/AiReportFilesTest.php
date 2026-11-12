<?php

namespace Tests\Feature;

use App\Models\AiFile;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiProvider;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeAi;
use Tests\TestCase;

class AiReportFilesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Storage::fake('local');
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash'], 'business_name' => 'Kedai Uji',
            'ai_enabled' => '1', 'ai_api_key' => Crypt::encryptString('sk-ant-test')]);
        $this->app->bind(AiProvider::class, FakeAi::class);

        $outlet = Outlet::create(['name' => 'Resto Pusat']);
        $this->admin = User::factory()->create(['outlet_id' => $outlet->id]);
        $this->admin->assignRole('Admin');
        $menu = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 20000, 'track_stock' => false]);
        $sales = app(SaleService::class);
        $sales->openShift($this->admin, $outlet->id, 0);
        $sales->checkout($this->admin, $outlet->id, ['items' => [['product_id' => $menu->id, 'qty' => 3]], 'payments' => [['method' => 'cash', 'amount' => 100000]]]);
    }

    private function make(string $type, string $format, ?string $note = null): array
    {
        $out = [];
        FakeAi::$script = function ($execute) use ($type, $format, $note, &$out) {
            $out = json_decode($execute('buat_laporan', ['jenis' => $type, 'format' => $format, 'catatan' => $note,
                'dari' => today()->startOfMonth()->toDateString(), 'sampai' => today()->toDateString()]), true);
            return 'Berkas siap.';
        };
        $answer = app(AiAssistant::class)->ask($this->admin, 't', 'buatkan laporan');
        return [$answer, $out];
    }

    public function test_a_pdf_report_is_made_from_the_report_figures_and_labels_the_ai_note(): void
    {
        [$answer, $out] = $this->make('laba_rugi', 'pdf', 'Laba bulan ini stabil.');
        $file = AiFile::sole();

        $this->assertSame('pdf', $file->format);
        $this->assertSame($file->name, $out['nama']);
        $this->assertSame([['id' => $file->id, 'name' => $file->name, 'format' => 'pdf']], $answer->meta['files']);
        $bytes = Storage::disk('local')->get($file->path);
        $this->assertStringStartsWith('%PDF', $bytes);
        $this->assertGreaterThan(1500, strlen($bytes));
        $this->assertEqualsWithDelta(now()->addHours(24)->timestamp, $file->expires_at->timestamp, 5);
    }

    public function test_an_excel_report_has_a_sheet_per_table_and_real_numbers(): void
    {
        $this->make('penjualan', 'excel');
        $file = AiFile::sole();
        $this->assertSame('xlsx', $file->format);

        $zip = new \ZipArchive();
        $this->assertTrue($zip->open(Storage::disk('local')->path($file->path)));
        $workbook = $zip->getFromName('xl/workbook.xml');
        $this->assertStringContainsString('Penjualan per hari', $workbook);
        $this->assertStringContainsString('Menu terlaris', $workbook);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('<v>60000</v>', $sheet);       // 3 x 20.000 as a number, not "Rp60.000" text
        $this->assertStringContainsString('Laporan Penjualan', $sheet);
    }

    public function test_only_the_owner_of_a_file_can_download_it_and_only_until_it_expires(): void
    {
        $this->make('menu_terlaris', 'pdf');
        $file = AiFile::sole();

        $this->actingAs($this->admin)->get(route('ai.file', $file->id))->assertOk()->assertHeader('content-type', 'application/pdf');

        $other = User::factory()->create();
        $other->assignRole('Admin');
        $this->actingAs($other)->get(route('ai.file', $file->id))->assertNotFound();

        $this->travel(25)->hours();
        $this->actingAs($this->admin)->get(route('ai.file', $file->id))->assertNotFound();
        $this->artisan('ai:bersihkan')->assertSuccessful();
        $this->assertSame(0, AiFile::count());
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_a_report_needs_the_permission_of_that_report(): void
    {
        $this->admin->roles()->detach();
        $this->admin->givePermissionTo(['ai.ask', 'reports.sales']);       // no finance
        [, $out] = $this->make('laba_rugi', 'pdf');
        $this->assertSame(0, AiFile::count());
        $this->assertArrayNotHasKey('nama', $out ?? []);
    }
}
