<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiMessage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'thread', 'role', 'content', 'meta', 'model', 'tokens_in', 'tokens_out'];

    protected function casts(): array
    {
        return ['meta' => 'array'];
    }
}
