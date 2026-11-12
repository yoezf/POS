<?php

namespace App\Services\Ai;

final class AiResult
{
    public function __construct(public string $text, public int $tokensIn = 0, public int $tokensOut = 0, public string $model = '')
    {
    }
}
