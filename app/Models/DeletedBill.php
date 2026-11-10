<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeletedBill extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['outlet_id', 'user_id', 'cashier_id', 'number', 'label', 'total', 'items', 'kitchen', 'bill_created_at'];

    protected function casts(): array
    {
        return ['total' => 'float', 'items' => 'array', 'kitchen' => 'boolean', 'bill_created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
