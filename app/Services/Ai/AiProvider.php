<?php

namespace App\Services\Ai;

/**
 * One AI vendor behind a small door, so another one (Gemini, GPT...) can be added without touching the
 * assistant. The provider runs the whole tool loop in its own format and calls $execute for each tool.
 */
interface AiProvider
{
    /**
     * @param list<array{role: string, content: string}> $history  earlier turns as plain text, the new question last
     * @param list<array{name: string, description: string, schema: array}> $tools
     * @param callable(string, array): string $execute  runs one tool, returns what the model should read
     * @throws AiException
     */
    public function run(string $system, array $history, array $tools, callable $execute): AiResult;
}
