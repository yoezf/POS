<?php

namespace Tests\Feature;

use App\Models\AiMessage;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiException;
use App\Services\Ai\AiProvider;
use App\Services\ReportService;
use App\Services\SaleService;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\Support\FakeAi;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    private Outlet $outlet;
    private User $admin;
    private User $kasir;

    protected function setUp(): void
    {
        parent::setUp();
        (new RolesSeeder())->run();
        Setting::put(['setup_completed_at' => now()->toDateTimeString(), 'payment_methods' => ['cash'],
            'ai_enabled' => '1', 'ai_api_key' => Crypt::encryptString('sk-ant-test'), 'ai_daily_limit' => '30']);
        $this->app->bind(AiProvider::class, FakeAi::class);
        FakeAi::$script = fn () => 'ok';

        $this->outlet = Outlet::create(['name' => 'Resto Pusat']);
        $this->admin = User::factory()->create(['outlet_id' => $this->outlet->id, 'name' => 'Bu Admin']);
        $this->admin->assignRole('Admin');
        $this->kasir = User::factory()->create(['outlet_id' => $this->outlet->id]);
        $this->kasir->assignRole('Kasir');

        $menu = Product::create(['name' => 'Es Teh', 'type' => 'menu', 'unit_id' => Unit::where('name', 'Pcs')->value('id'), 'price' => 20000, 'track_stock' => false]);
        $sales = app(SaleService::class);
        $sales->openShift($this->admin, $this->outlet->id, 0);
        $sales->checkout($this->admin, $this->outlet->id, ['items' => [['product_id' => $menu->id, 'qty' => 2]], 'payments' => [['method' => 'cash', 'amount' => 50000]]]);
    }

    private function ask(User $user, string $q, string $thread = 't1'): AiMessage
    {
        return app(AiAssistant::class)->ask($user, $thread, $q);
    }

    public function test_the_answer_keeps_the_table_and_source_of_the_report_it_read(): void
    {
        FakeAi::$script = function ($execute) {
            $execute('ringkasan_penjualan', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]);
            return 'Penjualan hari ini baik.';
        };
        $a = $this->ask($this->admin, 'Rangkum penjualan hari ini');

        $this->assertSame('Penjualan hari ini baik.', $a->content);
        $this->assertSame('ringkasan_penjualan', $a->meta['calls'][0]['alat']);
        $this->assertStringContainsString('Laporan penjualan', $a->meta['sources'][0]);
        $net = app(ReportService::class)->sales([$this->outlet->id], today(), today())['net'];
        $this->assertStringContainsString('Rp' . number_format($net, 0, ',', '.'), json_encode($a->meta['tables'][0]['rows']));
        $this->assertSame([120, 30], [$a->tokens_in, $a->tokens_out]);
        $this->assertSame(2, AiMessage::count()); // the question and the answer
        $this->assertStringContainsString(today()->format('Y-m-d'), FakeAi::$seen['system']);
    }

    public function test_tools_follow_the_permissions_of_the_person_asking(): void
    {
        $this->admin->revokePermissionTo('reports.finance');
        $this->admin->roles()->detach();
        $this->admin->givePermissionTo(['ai.ask', 'reports.sales']);
        $this->ask($this->admin, 'halo');
        $this->assertContains('ringkasan_penjualan', FakeAi::$seen['tools']);
        $this->assertNotContains('laba_rugi', FakeAi::$seen['tools']);

        FakeAi::$script = fn ($execute) => $execute('laba_rugi', ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()]);
        $answer = $this->ask($this->admin, 'laba?');
        $this->assertStringContainsString('Galat', $answer->content);   // refused, and the model was told so
        $this->assertSame([], $answer->meta['tables']);
    }

    public function test_bad_parameters_and_other_outlets_are_refused_with_a_clear_message(): void
    {
        $other = Outlet::create(['name' => 'Cabang Lain']);
        FakeAi::$script = fn ($execute) => implode(' | ', [
            $execute('ringkasan_penjualan', ['dari' => 'kemarin', 'sampai' => '2026-01-01']),
            $execute('ringkasan_penjualan', ['dari' => '2026-01-01', 'sampai' => '2028-01-01']),
            $execute('ringkasan_penjualan', ['dari' => '2026-01-01', 'sampai' => '2026-01-02', 'outlet' => 'Cabang Lain']),
        ]);
        $text = $this->ask($this->admin, 'x')->content;     // the admin works at one outlet only
        $this->assertStringContainsString('format YYYY-MM-DD', str_replace('berformat ', 'format ', $text));
        $this->assertStringContainsString('maksimal 366 hari', $text);
        $this->assertStringContainsString('tidak ditemukan', $text);
        $this->assertStringNotContainsString($other->name . ',', $text);
    }

    public function test_off_by_default_without_key_and_limited_per_day(): void
    {
        Setting::put(['ai_daily_limit' => '1']);
        $this->ask($this->admin, 'satu');
        try {
            $this->ask($this->admin, 'dua');
            $this->fail('The daily limit should stop the second question.');
        } catch (AiException $e) {
            $this->assertStringContainsString('Batas 1 pertanyaan', $e->getMessage());
        }

        Setting::put(['ai_enabled' => '0']);
        $this->expectException(AiException::class);
        $this->ask($this->admin, 'tiga', 't2');
    }

    public function test_only_people_with_the_permission_open_the_page_and_ask(): void
    {
        $this->actingAs($this->kasir)->get(route('ai.index'))->assertForbidden();
        $this->actingAs($this->kasir)->postJson(route('ai.ask'), ['message' => 'halo'])->assertForbidden();

        FakeAi::$script = fn () => 'Halo, ini jawabannya.';
        $this->actingAs($this->admin)->get(route('ai.index'))->assertOk()->assertSee('Tanya apa saja');
        $this->actingAs($this->admin)->postJson(route('ai.ask'), ['message' => 'halo'])->assertOk()->assertJsonPath('message.content', 'Halo, ini jawabannya.');
        Setting::put(['ai_enabled' => '0']);
        $this->actingAs($this->admin)->postJson(route('ai.ask'), ['message' => 'halo'])->assertStatus(422)->assertJsonPath('error', fn ($e) => str_contains($e, 'belum dinyalakan'));
    }

    public function test_key_is_stored_encrypted_and_switching_on_needs_a_key_and_consent(): void
    {
        Setting::put(['ai_enabled' => '0', 'ai_api_key' => '']);
        $form = ['business_name' => 'Kedai', 'payment_methods' => ['cash'], 'receipt_paper' => '58', 'ai_form' => 1, 'ai_model' => 'claude-haiku-5-5', 'ai_daily_limit' => 20];
        $this->actingAs($this->admin);

        $this->put(route('settings.update'), $form + ['ai_enabled' => 1, 'ai_consent' => 1])->assertSessionHasErrors('ai_api_key');
        $this->put(route('settings.update'), $form + ['ai_enabled' => 1, 'ai_api_key' => 'sk-ant-rahasia'])->assertSessionHasErrors('ai_consent');
        $this->assertSame('0', Setting::get('ai_enabled'));

        $this->put(route('settings.update'), $form + ['ai_enabled' => 1, 'ai_consent' => 1, 'ai_api_key' => 'sk-ant-rahasia'])->assertSessionHasNoErrors();
        $this->assertSame('1', Setting::get('ai_enabled'));
        $this->assertStringNotContainsString('rahasia', (string) Setting::get('ai_api_key'));
        $this->assertSame('sk-ant-rahasia', Crypt::decryptString(Setting::get('ai_api_key')));
    }
}
