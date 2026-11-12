<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class QrisPayment extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = ['outlet_id', 'user_id', 'sale_id', 'trx_id', 'mode', 'requested_amount', 'unique_code', 'amount', 'fee_amount', 'fee_bearer', 'status', 'provider', 'matched_at', 'expires_at'];

    protected function casts(): array
    {
        return ['matched_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    /** Shown to the cashier and the owner. */
    public function toArray(): array
    {
        return [
            'id' => $this->id, 'trx_id' => $this->trx_id, 'mode' => $this->mode, 'status' => $this->status, 'provider' => $this->provider,
            'requested_amount' => $this->requested_amount, 'unique_code' => $this->unique_code, 'amount' => $this->amount, 'fee_amount' => $this->fee_amount,
            'seconds_left' => $this->status === 'pending' ? max(0, (int) now()->diffInSeconds($this->expires_at, false)) : 0,
        ];
    }
}
