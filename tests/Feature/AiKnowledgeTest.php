<?php

namespace Tests\Feature;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\User;
use App\Services\Ai\AiAssistant;
use App\Services\Ai\AiProvider;
use App\Services\Ai\KnowledgeBase;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\Support\FakeAi;
use Tests\TestCase;

class AiKnowledgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_questions_find_the_right_section_and_nonsense_finds_nothing(): void
    {
        $kb = new KnowledgeBase();
        $this->assertSame('Retur sebagian', $kb->search('bagaimana cara retur sebagian?')[0]['title']);
        $this->assertSame('PIN atasan', $kb->search('lupa PIN atasan dikunci berapa lama')[0]['title']);
        $this->assertStringContainsStringIgnoringCase('promo', $kb->search('bikin voucher happy hour')[0]['title']);
        $this->assertSame('Tabel paket dan fitur', $kb->search('apa beda paket usaha dan pro')[0]['title']);
        $this->assertSame([], $kb->search('zzzz qqqq'));
        $this->assertSame([], $kb->search('apa itu'));        // only filler words
    }

    public function test_the_guide_agrees_with_the_numbers_in_the_code(): void
    {
        $text = collect((new KnowledgeBase())->sections())->map(fn ($s) => $s['title'] . "\n" . $s['body'])->implode("\n");
        $this->assertStringContainsString(config('pos.trial_days') . ' hari', $text);
        $this->assertStringContainsString('masa tenggang ' . config('pos.grace_days') . ' hari', $text);
        $this->assertStringContainsString('bawaan ' . Setting::DEFAULTS['discount_limit_pct'] . '%', $text);
        $this->assertStringContainsString(str_replace(':', '.', config('pos.summary_at')), $text);
        // The package table comes from config, so every feature the code gates appears in it.
        foreach (config('pos.features') as $feature) {
            $this->assertStringContainsString($feature[1], $text);
        }
        foreach (config('pos.plans') as $plan) {
            $this->assertStringContainsString('Paket ' . $plan['label'], $text);
        }
    }

    public function test_the_assistant_answers_system_questions_through_the_guide_tool(): void
    {
        (new RolesSeeder())->run();
        Setting::put(['ai_enabled' => '1', 'ai_api_key' => Crypt::encryptString('sk-ant-test')]);
        $this->app->bind(AiProvider::class, FakeAi::class);
        $admin = User::factory()->create(['outlet_id' => Outlet::create(['name' => 'A'])->id]);
        $admin->assignRole('Admin');

        FakeAi::$script = fn ($execute) => $execute('cari_panduan', ['pertanyaan' => 'bagaimana retur sebagian']) . ' || ' . $execute('cari_panduan', ['pertanyaan' => 'zzzz qqqq']);
        $answer = app(AiAssistant::class)->ask($admin, 't', 'cara retur?');

        $this->assertStringContainsString('Retur sebagian', $answer->content);
        $this->assertStringContainsString('jangan menebak', $answer->content);        // the "not in the guide" instruction
        $this->assertStringContainsString('Panduan sistem: Retur sebagian', $answer->meta['sources'][0]);
        $this->assertContains('cari_panduan', FakeAi::$seen['tools']);
    }
}
