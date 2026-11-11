<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sale extends Model
{
    protected $fillable = [
        'number', 'client_uuid', 'outlet_id', 'user_id', 'shift_id', 'status', 'label', 'takeaway', 'refund_of', 'subtotal', 'discount', 'promo_id', 'discount_label', 'discount_reason',
        'service_rate', 'service', 'tax_name', 'tax_rate', 'tax', 'tax_included',
        'total', 'paid', 'change', 'note', 'paid_at', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'float', 'discount' => 'float', 'total' => 'float', 'takeaway' => 'boolean', 'service_rate' => 'float',
            'service' => 'float', 'tax_rate' => 'float', 'tax' => 'float', 'tax_included' => 'boolean', 'paid' => 'float', 'change' => 'float',
            'paid_at' => 'datetime', 'voided_at' => 'datetime', 'kitchen_sent' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(SaleItem::class)->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
