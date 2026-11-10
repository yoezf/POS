<?php

namespace App\Services;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Stock;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Models\Supplier;
use App\Models\Transfer;
use App\Models\TransferItem;
use App\Models\Unit;
use App\Models\User;
use App\Models\Waste;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Purchases, transfers, stock counts and waste. Every stock change goes through StockService. */
class StockOpsService
{
    public function __construct(private StockService $stock)
    {
    }

    // --- purchases --------------------------------------------------------------------------------

    /**
     * Book a purchase: stock in, and each item's latest buying price per stock unit becomes its cost (HPP).
     * $lines: [product_id, qty, unit_id, price per unit_id]
     */
    public function purchase(User $user, int $outletId, ?int $supplierId, string $date, ?string $note, array $lines): Purchase
    {
        $this->assertOutlet($user, $outletId);
        $rows = [];
        foreach (array_values($lines) as $n => $line) {
            $product = $this->trackedProduct((int) ($line['product_id'] ?? 0), "lines.$n");
            $unit = Unit::find((int) ($line['unit_id'] ?? 0)) ?? $product->unit;
            $qty = round((float) ($line['qty'] ?? 0), 4);
            $price = round((float) ($line['price'] ?? 0), 2);
            if (!$unit->canConvertTo($product->unit)) {
                throw ValidationException::withMessages(["lines.$n" => "Satuan {$unit->name} tidak cocok untuk {$product->name} (stoknya dalam {$product->unit->name})."]);
            }
            if ($qty <= 0 || $price < 0) {
                throw ValidationException::withMessages(["lines.$n" => "Jumlah dan harga {$product->name} harus diisi dengan benar."]);
            }
            $rows[] = compact('product', 'unit', 'qty', 'price') + ['stock' => $unit->convert($qty, $product->unit)];
        }
        if (!$rows) {
            throw ValidationException::withMessages(['lines' => 'Tambahkan minimal satu barang.']);
        }

        return DB::transaction(function () use ($user, $outletId, $supplierId, $date, $note, $rows) {
            $purchase = $this->numbered(new Purchase([
                'outlet_id' => $outletId, 'supplier_id' => $supplierId, 'user_id' => $user->id,
                'purchased_on' => $date, 'note' => $note, 'status' => 'posted',
                'total' => round(array_sum(array_map(fn ($r) => $r['qty'] * $r['price'], $rows)), 2),
            ]), 'PB');
            $supplier = $supplierId ? Supplier::find($supplierId)?->name : null;
            foreach ($rows as $r) {
                PurchaseItem::create([
                    'purchase_id' => $purchase->id, 'product_id' => $r['product']->id, 'qty' => $r['qty'], 'unit_id' => $r['unit']->id,
                    'qty_stock' => $r['stock'], 'price' => $r['price'], 'total' => round($r['qty'] * $r['price'], 2),
                ]);
                $this->stock->move($outletId, $r['product'], $r['stock'], 'purchase', $purchase->number, $supplier);
                if ($r['stock'] > 0) {
                    $r['product']->update(['cost' => round($r['qty'] * $r['price'] / $r['stock'], 2)]);
                }
            }
            return $purchase->fresh('items');
        });
    }

    public function voidPurchase(Purchase $purchase, User $user, string $reason): Purchase
    {
        $this->assertOutlet($user, $purchase->outlet_id);
        if ($purchase->status !== 'posted') {
            throw ValidationException::withMessages(['reason' => 'Pembelian ini sudah dibatalkan.']);
        }
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Tulis alasan pembatalan.']);
        }
        return DB::transaction(function () use ($purchase, $reason) {
            foreach ($purchase->items()->with('product')->get() as $item) {
                $this->stock->move($purchase->outlet_id, $item->product, -$item->qty_stock, 'purchase_void', $purchase->number, $reason);
            }
            $purchase->update(['status' => 'void', 'voided_at' => now(), 'void_reason' => mb_substr($reason, 0, 255)]);
            return $purchase;
        });
    }

    // --- transfers -------------------------------------------------------------------------------

    /** Send stock to another outlet: it leaves the sending outlet now. $lines: [product_id, qty] in the product's unit. */
    public function sendTransfer(User $user, int $fromId, int $toId, ?string $note, array $lines): Transfer
    {
        $this->assertOutlet($user, $fromId);
        $to = Outlet::where('is_active', true)->find($toId);
        if (!$to || $toId === $fromId) {
            throw ValidationException::withMessages(['to_outlet_id' => 'Pilih outlet tujuan yang lain dan masih aktif.']);
        }
        $rows = $this->qtyLines($lines);

        return DB::transaction(function () use ($user, $fromId, $to, $note, $rows) {
            $transfer = $this->numbered(new Transfer([
                'from_outlet_id' => $fromId, 'to_outlet_id' => $to->id, 'user_id' => $user->id, 'status' => 'sent', 'note' => $note,
            ]), 'TR');
            foreach ($rows as [$product, $qty]) {
                TransferItem::create(['transfer_id' => $transfer->id, 'product_id' => $product->id, 'qty' => $qty]);
                $this->stock->move($fromId, $product, -$qty, 'transfer_out', $transfer->number, 'ke ' . $to->name);
            }
            return $transfer->fresh('items');
        });
    }

    /** The receiving outlet confirms what really arrived; any shortfall is shown on the transfer. $received: [item id => qty] */
    public function receiveTransfer(Transfer $transfer, User $user, array $received): Transfer
    {
        $this->assertOutlet($user, $transfer->to_outlet_id);
        if ($transfer->status !== 'sent') {
            throw ValidationException::withMessages(['received' => 'Transfer ini sudah diterima atau dibatalkan.']);
        }
        return DB::transaction(function () use ($transfer, $user, $received) {
            $from = $transfer->from->name;
            foreach ($transfer->items()->with('product')->get() as $item) {
                $qty = round(max(0, (float) ($received[$item->id] ?? $item->qty)), 4);
                $item->update(['qty_received' => $qty]);
                $this->stock->move($transfer->to_outlet_id, $item->product, $qty, 'transfer_in', $transfer->number, 'dari ' . $from);
            }
            $transfer->update(['status' => 'received', 'received_at' => now(), 'received_by' => $user->id]);
            return $transfer->fresh('items');
        });
    }

    /** Called back before it arrives: the stock returns to the sending outlet. */
    public function cancelTransfer(Transfer $transfer, User $user): Transfer
    {
        $this->assertOutlet($user, $transfer->from_outlet_id);
        if ($transfer->status !== 'sent') {
            throw ValidationException::withMessages(['transfer' => 'Transfer yang sudah diterima tidak bisa dibatalkan.']);
        }
        return DB::transaction(function () use ($transfer) {
            foreach ($transfer->items()->with('product')->get() as $item) {
                $this->stock->move($transfer->from_outlet_id, $item->product, $item->qty, 'transfer_cancel', $transfer->number);
            }
            $transfer->update(['status' => 'cancelled']);
            return $transfer;
        });
    }

    // --- counts and waste ------------------------------------------------------------------------

    /**
     * Save a blind count: each counted item is set to what was counted, and the difference against
     * the system is kept with its value. $counted: [product_id => qty], only the items counted.
     */
    public function postCount(User $user, int $outletId, array $counted, ?string $note): StockCount
    {
        $this->assertOutlet($user, $outletId);
        $counted = array_filter($counted, fn ($v) => $v !== null && $v !== '');
        if (!$counted) {
            throw ValidationException::withMessages(['counted' => 'Isi hasil hitung minimal satu barang.']);
        }
        return DB::transaction(function () use ($user, $outletId, $counted, $note) {
            $count = $this->numbered(new StockCount(['outlet_id' => $outletId, 'user_id' => $user->id, 'note' => $note]), 'HS');
            $value = 0;
            foreach ($counted as $productId => $qty) {
                $product = $this->trackedProduct((int) $productId, 'counted');
                $qty = round((float) $qty, 4);
                if ($qty < 0) {
                    throw ValidationException::withMessages(['counted' => "Hasil hitung {$product->name} tidak boleh minus."]);
                }
                $system = (float) (Stock::where(['outlet_id' => $outletId, 'product_id' => $product->id])->lockForUpdate()->value('qty') ?? 0);
                $cost = $product->unitCost();
                StockCountItem::create(['stock_count_id' => $count->id, 'product_id' => $product->id, 'system_qty' => $system, 'counted_qty' => $qty, 'cost' => $cost]);
                $this->stock->setTo($outletId, $product, $qty, 'count', $count->number);
                $value += ($qty - $system) * $cost;
            }
            $count->update(['value_difference' => round($value, 2)]);
            return $count->fresh('items');
        });
    }

    /** Stock that left without a sale. A menu with a recipe takes its bahan, like a sale would. */
    public function waste(User $user, int $outletId, int $productId, float $qty, ?int $unitId, string $reason, ?string $note): Waste
    {
        $this->assertOutlet($user, $outletId);
        $product = Product::with('unit', 'recipeItems')->where('is_active', true)->find($productId)
            ?? throw ValidationException::withMessages(['product_id' => 'Barang tidak ditemukan atau nonaktif.']);
        if (!array_key_exists($reason, Waste::REASONS)) {
            throw ValidationException::withMessages(['reason' => 'Pilih alasan.']);
        }
        if (!$product->track_stock && $product->recipeItems->isEmpty()) {
            throw ValidationException::withMessages(['product_id' => "{$product->name} tidak dihitung stoknya."]);
        }
        $unit = $unitId ? Unit::findOrFail($unitId) : $product->unit;
        if (!$unit->canConvertTo($product->unit)) {
            throw ValidationException::withMessages(['unit_id' => "Satuan {$unit->name} tidak cocok untuk {$product->name}."]);
        }
        $qty = round($unit->convert($qty, $product->unit), 4);
        if ($qty <= 0) {
            throw ValidationException::withMessages(['qty' => 'Jumlah harus lebih dari 0.']);
        }

        return DB::transaction(function () use ($user, $outletId, $product, $qty, $reason, $note) {
            $waste = Waste::create([
                'outlet_id' => $outletId, 'product_id' => $product->id, 'user_id' => $user->id, 'qty' => $qty,
                'reason' => $reason, 'note' => $note, 'value' => round($qty * $product->unitCost(), 2),
            ]);
            $this->stock->consume($outletId, $product, $qty, 'BK-' . $waste->id, 'waste');
            return $waste;
        });
    }

    // --- pieces ----------------------------------------------------------------------------------

    private function assertOutlet(User $user, int $outletId): void
    {
        if (!in_array($outletId, $user->outletIds(), true)) {
            throw ValidationException::withMessages(['outlet' => 'Anda tidak bekerja di outlet ini.']);
        }
    }

    private function trackedProduct(int $id, string $field): Product
    {
        $product = Product::with('unit')->where('is_active', true)->where('track_stock', true)->find($id);
        return $product ?? throw ValidationException::withMessages([$field => 'Barang tidak ditemukan, nonaktif, atau tidak dihitung stoknya.']);
    }

    /** @return array<int, array{0: Product, 1: float}> */
    private function qtyLines(array $lines): array
    {
        $rows = [];
        foreach (array_values($lines) as $n => $line) {
            $product = $this->trackedProduct((int) ($line['product_id'] ?? 0), "lines.$n");
            $qty = round((float) ($line['qty'] ?? 0), 4);
            if ($qty <= 0) {
                throw ValidationException::withMessages(["lines.$n" => "Jumlah {$product->name} harus lebih dari 0."]);
            }
            $rows[] = [$product, $qty];
        }
        if (!$rows) {
            throw ValidationException::withMessages(['lines' => 'Tambahkan minimal satu barang.']);
        }
        return $rows;
    }

    /** Save with a readable number: PB-261111-00007 (date for people, id for uniqueness). */
    private function numbered(Model $model, string $prefix): Model
    {
        $model->number = $prefix . '-TMP-' . uniqid('', true);
        $model->save();
        $model->number = $prefix . '-' . now()->format('ymd') . '-' . str_pad((string) $model->id, 5, '0', STR_PAD_LEFT);
        $model->save();
        return $model;
    }
}
