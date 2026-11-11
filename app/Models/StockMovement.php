<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line of the kartu stok. Written only by App\Services\StockService, never edited. */
class StockMovement extends Model
{
    public const UPDATED_AT = null;

    public const TYPES = [
        'opening' => 'Stok awal', 'adjust' => 'Penyesuaian', 'sale' => 'Penjualan', 'void' => 'Batal jual', 'refund' => 'Retur',
        'purchase' => 'Pembelian', 'transfer_in' => 'Transfer masuk', 'transfer_out' => 'Transfer keluar',
        'count' => 'Hitung stok', 'waste' => 'Barang keluar',
        'purchase_void' => 'Batal beli', 'transfer_cancel' => 'Transfer dibatalkan',
    ];

    protected $fillable = ['outlet_id', 'product_id', 'qty', 'balance', 'type', 'reference', 'note', 'user_id'];

    protected function casts(): array
    {
        return ['qty' => 'float', 'balance' => 'float'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
