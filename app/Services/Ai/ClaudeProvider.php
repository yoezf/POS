<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;
use Anthropic\Messages\ToolUseBlock;
use App\Models\Setting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** Claude through the official PHP SDK, with the owner's own API key (Pengaturan > Asisten AI). */
class ClaudeProvider implements AiProvider
{
    public const MODELS = [
        'claude-haiku-5-5' => 'Claude Haiku 5.5 (hemat, cepat)',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (analisis lebih dalam)',
    ];
    private const MAX_STEPS = 6;   // tool rounds in one question

    public function run(string $system, array $history, array $tools, callable $execute): AiResult
    {
        $model = Setting::get('ai_model');
        $model = isset(self::MODELS[$model]) ? $model : 'claude-haiku-5-5';
        $client = new Client(apiKey: $this->key());

        $messages = array_map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']], $history);
        $apiTools = array_map(fn ($t) => ['name' => $t['name'], 'description' => $t['description'], 'inputSchema' => $t['schema']], $tools);
        $in = $out = 0;

        try {
            for ($step = 0; $step < self::MAX_STEPS; $step++) {
                $response = $client->messages->create(
                    model: $model, maxTokens: 4096, system: $system, tools: $apiTools, messages: $messages,
                    outputConfig: ['effort' => 'medium'],
                );
                $in += $response->usage->inputTokens + (int) $response->usage->cacheReadInputTokens + (int) $response->usage->cacheCreationInputTokens;
                $out += $response->usage->outputTokens;

                if ($response->stopReason !== 'tool_use') {
                    $text = trim(implode("\n", array_map(fn ($b) => $b->text, array_filter($response->content, fn ($b) => $b->type === 'text'))));
                    if ($response->stopReason === 'refusal' || $text === '') {
                        $text = 'Maaf, saya tidak bisa menjawab permintaan itu. Coba tulis ulang pertanyaannya.';
                    }
                    return new AiResult($text, $in, $out, $model);
                }

                $results = [];
                foreach ($response->content as $block) {
                    if ($block instanceof ToolUseBlock) {
                        $results[] = ['type' => 'tool_result', 'toolUseID' => $block->id, 'content' => $execute($block->name, (array) $block->input)];
                    }
                }
                // The assistant turn goes back as the SDK gave it (thinking blocks included, unchanged).
                $messages[] = ['role' => 'assistant', 'content' => $response->content];
                $messages[] = ['role' => 'user', 'content' => $results];
            }
        } catch (AuthenticationException) {
            throw new AiException('Kunci API ditolak. Periksa kunci di Pengaturan > Asisten AI.');
        } catch (RateLimitException) {
            throw new AiException('Layanan AI sedang sibuk atau kuota kunci API habis. Coba lagi sebentar.');
        } catch (APIConnectionException) {
            throw new AiException('Tidak bisa terhubung ke layanan AI. Periksa koneksi internet server.');
        } catch (APIException $e) {
            report($e);
            throw new AiException('Layanan AI gagal menjawab. Coba lagi nanti.');
        }

        return new AiResult('Pertanyaan ini terlalu rumit untuk sekali jawab. Coba pecah menjadi pertanyaan yang lebih kecil.', $in, $out, $model);
    }

    private function key(): string
    {
        $stored = (string) Setting::get('ai_api_key');
        if ($stored === '') {
            throw new AiException('Kunci API AI belum diisi di Pengaturan > Asisten AI.');
        }
        try {
            return Crypt::decryptString($stored);
        } catch (DecryptException) {
            throw new AiException('Kunci API tersimpan tidak terbaca. Isi ulang di Pengaturan > Asisten AI.');
        }
    }
}
