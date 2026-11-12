<?php

namespace App\Services\Ai;

/** An AI problem the user can understand (not set up, limit reached, key refused...). The message is shown as is. */
class AiException extends \RuntimeException
{
}
