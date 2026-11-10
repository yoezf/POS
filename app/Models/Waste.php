<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Stock that left without being sold: spoiled, broken, spilled, tasted... */
class Waste extends Model
{
    public const UPDATED_AT = null;

    public const REASONS = ['rusak' => 'Rusak', 'basi' => 'Basi / kedaluwarsa', 'tumpah' => 'Tumpah / jatuh', 'dicicip' => 'Dicicip / uji rasa', 'lain' => 'Lainnya'];

    protected $fillable = ['outlet_id', 'product_id', 'user_id', 'qty', 'reason', 'note', 'value'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'value' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
