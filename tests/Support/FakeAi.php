<?php

namespace Tests\Support;

use App\Services\Ai\AiProvider;
use App\Services\Ai\AiResult;

/** Stands in for the AI vendor: runs a script that calls tools the way the model would. */
class FakeAi implements AiProvider
{
    public static ?\Closure $script = null;
    public static array $seen = [];

    public function run(string $system, array $history, array $tools, callable $execute): AiResult
    {
        self::$seen = ['system' => $system, 'history' => $history, 'tools' => array_column($tools, 'name')];
        $text = (self::$script)($execute);
        return new AiResult($text, 120, 30, 'fake-model');
    }
}
