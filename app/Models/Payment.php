<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Part of a sale's total paid with one method. Cash is stored after change, so payments add up to the total. */
class Payment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['sale_id', 'method', 'amount'];

    protected function casts(): array
    {
        return ['amount' => 'float'];
    }

    public function label(): string
    {
        return Setting::PAYMENT_METHODS[$this->method] ?? $this->method;
    }
}
