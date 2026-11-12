<?php

namespace App\Services;

use App\Models\Outlet;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Promo;
use App\Models\QrisPayment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Support\Charges;
use App\Support\Plan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sales: shifts, checkout, open bills and voids. Prices, costs and totals are always taken from the
 * database here; what the POS screen sends is only "which products, how many, which toppings, notes".
 */
class SaleService
{
    public const MAX_QTY = 999;

    public function __construct(private StockService $stock, private KitchenService $kitchen, private ApprovalService $approvals)
    {
    }

    public function currentShift(User $user, int $outletId): ?Shift
    {
        return Shift::where(['user_id' => $user->id, 'outlet_id' => $outletId])->whereNull('closed_at')->latest('id')->first();
    }

    /** Open a shift; a second tap returns the one already open. */
    public function openShift(User $user, int $outletId, float $openingCash): Shift
    {
        $this->assertOutlet($user, $outletId);
        if ($openingCash < 0) {
            throw ValidationException::withMessages(['opening_cash' => 'Modal awal tidak boleh minus.']);
        }
        return DB::transaction(fn () => $this->currentShift($user, $outletId)
            ?? Shift::create(['outlet_id' => $outletId, 'user_id' => $user->id, 'opening_cash' => $openingCash, 'opened_at' => now()]));
    }

    /** The shift that is open at an outlet right now (whoever opened it). */
    public function openShiftOf(int $outletId): ?Shift
    {
        return Shift::where('outlet_id', $outletId)->whereNull('closed_at')->latest('opened_at')->first();
    }

    /** What the shift took per method, and the cash that should be in the drawer. */
    public function shiftSummary(Shift $shift): array
    {
        $paid = Sale::where('shift_id', $shift->id)->where('status', 'paid');
        $byMethod = Payment::whereIn('sale_id', (clone $paid)->select('id'))
            ->selectRaw('method, SUM(amount) as total')->groupBy('method')->pluck('total', 'method')->map(fn ($v) => (float) $v);

        $drawer = (float) \App\Models\Expense::where('shift_id', $shift->id)->where('from_drawer', true)->sum('amount');

        return [
            'drawer_expenses' => $drawer,
            'sales' => (clone $paid)->whereNull('refund_of')->count(),
            'total' => (float) (clone $paid)->sum('total'),
            'discount' => (float) (clone $paid)->sum('discount'),
            'voids' => Sale::where('shift_id', $shift->id)->where('status', 'void')->count(),
            'by_method' => $byMethod->all(),
            'expected_cash' => round($shift->opening_cash + ($byMethod['cash'] ?? 0) - $drawer, 2),
        ];
    }

    public function closeShift(Shift $shift, float $countedCash, ?string $note): Shift
    {
        if (!$shift->isOpen()) {
            throw ValidationException::withMessages(['counted_cash' => 'Shift ini sudah ditutup.']);
        }
        if ($countedCash < 0) {
            throw ValidationException::withMessages(['counted_cash' => 'Uang yang dihitung tidak boleh minus.']);
        }
        if (Sale::where('shift_id', $shift->id)->where('status', 'open')->exists()) {
            throw ValidationException::withMessages(['counted_cash' => 'Masih ada open bill di shift ini. Bayar atau hapus dulu sebelum tutup shift.']);
        }
        $shift->update([
            'closed_at' => now(),
            'expected_cash' => $this->shiftSummary($shift)['expected_cash'],
            'counted_cash' => round($countedCash, 2),
            'note' => $note,
        ]);
        return $shift;
    }

    /**
     * Pay a cart (or an open bill, with sale_id). $data: items[], discount, payments[], client_uuid?, sale_id?, note?
     * Each item: product_id, qty, note?, toppings: [product_id, qty per item].
     */
    public function checkout(User $user, int $outletId, array $data): Sale
    {
        if (!empty($data['client_uuid']) && ($done = Sale::where('client_uuid', $data['client_uuid'])->first())) {
            return $done; // the same sale sent again (retry, offline queue)
        }
        $this->assertOutlet($user, $outletId);
        $shift = $this->requireShift($user, $outletId);
        $lines = $this->buildLines($data['items'] ?? []);
        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        [$discount, $discountInfo, $approver] = $this->discount($user, $outletId, $data, $subtotal);
        $charged = $this->charged($outletId, $subtotal - $discount, !empty($data['takeaway']), $data['charge_service'] ?? null, $data['charge_tax'] ?? null);
        $total = $charged['total'];
        [$payments, $paid, $change] = $this->payments($data['payments'] ?? [], $total);
        $this->checkQris($outletId, $data['qris_id'] ?? null, $payments);

        return DB::transaction(function () use ($user, $outletId, $shift, $data, $lines, $subtotal, $discount, $discountInfo, $approver, $total, $payments, $paid, $change, $charged) {
            $sale = $this->openBillToReplace($outletId, $data['sale_id'] ?? null) ?? new Sale();
            $sale->fill([
                'client_uuid' => $data['client_uuid'] ?? $sale->client_uuid,
                'outlet_id' => $outletId, 'user_id' => $user->id, 'shift_id' => $shift->id, 'status' => 'paid',
                'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total, 'paid' => $paid, 'change' => $change,
                'note' => $data['note'] ?? $sale->note, 'paid_at' => now(),
            ] + $charged + $discountInfo);
            $this->saveWithNumber($sale);
            if ($approver) {
                $this->approvals->log($user, $approver, 'discount', $outletId, $sale->number, $discountInfo['discount_reason']);
            }
            $this->writeLines($sale, $lines);
            $this->kitchen->sendNew($sale, $lines);
            foreach ($payments as $p) {
                Payment::create(['sale_id' => $sale->id] + $p);
            }
            if (!empty($data['qris_id']) && collect($payments)->contains('method', 'qris_dinamis')) {
                // Locked: two sales cannot spend the same charge.
                $q = QrisPayment::whereKey($data['qris_id'])->lockForUpdate()->first();
                if (!$q || $q->sale_id) {
                    throw ValidationException::withMessages(['payments' => 'Pembayaran QRIS ini sudah dipakai di penjualan lain.']);
                }
                $q->update(['sale_id' => $sale->id]);
            }
            foreach ($sale->items()->with('product')->get() as $item) {
                $this->stock->consume($outletId, $item->product, $item->qty, $sale->number);
            }
            return $sale->fresh(['items', 'payments']);
        });
    }

    /** Save the cart as an open bill (not paid, no stock taken yet), or update one. */
    public function saveOpenBill(User $user, int $outletId, array $data): Sale
    {
        $this->assertOutlet($user, $outletId);
        $shift = $this->requireShift($user, $outletId);
        $lines = $this->buildLines($data['items'] ?? []);
        $label = trim((string) ($data['label'] ?? ''));
        if ($label === '') {
            throw ValidationException::withMessages(['label' => 'Beri nama open bill, misalnya "Meja 3".']);
        }
        $subtotal = round(array_sum(array_column($lines, 'total')), 2);
        $charged = $this->charged($outletId, $subtotal, !empty($data['takeaway']), $data['charge_service'] ?? null, $data['charge_tax'] ?? null);

        return DB::transaction(function () use ($user, $outletId, $shift, $data, $lines, $label, $subtotal, $charged) {
            $sale = $this->openBillToReplace($outletId, $data['sale_id'] ?? null) ?? new Sale();
            $sale->fill([
                'outlet_id' => $outletId, 'user_id' => $user->id, 'shift_id' => $shift->id, 'status' => 'open',
                'label' => mb_substr($label, 0, 60), 'subtotal' => $subtotal, 'discount' => 0, 'note' => $data['note'] ?? null,
            ] + $charged);
            $this->saveWithNumber($sale);
            $this->writeLines($sale, $lines);
            // An open bill is eaten before it is paid: the kitchen gets it now.
            $this->kitchen->sendNew($sale, $lines);
            return $sale->fresh('items');
        });
    }

    public function deleteOpenBill(Sale $sale, ?User $by = null): void
    {
        if ($sale->status !== 'open') {
            throw ValidationException::withMessages(['sale' => 'Hanya open bill yang bisa dihapus.']);
        }
        DB::transaction(function () use ($sale, $by) {
            \App\Models\DeletedBill::create([
                'outlet_id' => $sale->outlet_id, 'user_id' => $by?->id, 'cashier_id' => $sale->user_id, 'number' => $sale->number,
                'label' => $sale->label, 'total' => $sale->total, 'kitchen' => !empty($sale->kitchen_sent), 'bill_created_at' => $sale->created_at,
                'items' => $sale->items()->whereNull('parent_id')->get(['name', 'qty'])->map(fn ($i) => ['name' => $i->name, 'qty' => (float) $i->qty])->all(),
            ]);
            $sale->delete();
        });
    }

    /** Cancel a paid sale: everything its items used goes back into stock. */
    public function void(Sale $sale, User $user, string $reason): Sale
    {
        $reason = trim($reason);
        if ($sale->status !== 'paid') {
            throw ValidationException::withMessages(['reason' => 'Hanya penjualan yang sudah dibayar yang bisa dibatalkan.']);
        }
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Tulis alasan pembatalan.']);
        }
        if ($sale->refund_of || Sale::where('refund_of', $sale->id)->exists()) {
            throw ValidationException::withMessages(['reason' => 'Penjualan ini punya retur, jadi tidak bisa dibatalkan seluruhnya.']);
        }
        return DB::transaction(function () use ($sale, $user, $reason) {
            $sale = Sale::whereKey($sale->id)->lockForUpdate()->first();
            if ($sale->status !== 'paid') {
                return $sale; // voided by someone else a moment ago
            }
            foreach ($sale->items()->with('product')->get() as $item) {
                $this->stock->consume($sale->outlet_id, $item->product, -$item->qty, $sale->number, 'void');
            }
            $sale->update(['status' => 'void', 'voided_at' => now(), 'voided_by' => $user->id, 'void_reason' => mb_substr($reason, 0, 255)]);
            return $sale;
        });
    }

    /**
     * Refund some items of a paid sale. Stored as a new sale with negative amounts (see the migration),
     * sized as the share of the original's total, so discount, service and tax come back in proportion;
     * the last refund takes exactly what is left. $qtys = [sale_item_id => qty] of menu lines.
     * $restock puts the ingredients back; otherwise the goods are written off (cost stays).
     */
    public function refund(User $user, Sale $original, array $qtys, string $reason, bool $restock, ?string $method = null): Sale
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Tulis alasan retur.']);
        }
        $this->assertOutlet($user, $original->outlet_id);

        return DB::transaction(function () use ($user, $original, $qtys, $reason, $restock, $method) {
            $original = Sale::whereKey($original->id)->lockForUpdate()->firstOrFail();
            if ($original->status !== 'paid' || $original->refund_of) {
                throw ValidationException::withMessages(['items' => 'Hanya penjualan lunas yang bisa diretur.']);
            }
            $earlier = Sale::where('refund_of', $original->id)->get();
            $items = $original->items()->with('toppings')->whereNull('parent_id')->get()->keyBy('id');
            $already = SaleItem::whereIn('sale_id', $earlier->pluck('id'))->whereNotNull('refund_item_id')->whereNull('parent_id')
                ->selectRaw('refund_item_id, -SUM(qty) as q')->groupBy('refund_item_id')->pluck('q', 'refund_item_id');

            $gross = 0.0;
            $picked = [];
            foreach ($qtys as $id => $qty) {
                $qty = round((float) $qty, 3);
                if ($qty <= 0) {
                    continue;
                }
                $item = $items[(int) $id] ?? throw ValidationException::withMessages(['items' => 'Item itu bukan bagian dari penjualan ini.']);
                if ($qty > $item->qty - (float) ($already[$item->id] ?? 0) + 0.0005) {
                    throw ValidationException::withMessages(['items' => "Jumlah retur {$item->name} melebihi yang masih bisa diretur."]);
                }
                $gross += ($item->total + $item->toppings->sum('total')) / $item->qty * $qty;
                $picked[] = [$item, $qty];
            }
            if (!$picked) {
                throw ValidationException::withMessages(['items' => 'Pilih item yang diretur.']);
            }

            // What is left of the original after earlier refunds, and this refund's share of it.
            $left = fn (string $f) => (float) $original->{$f} + (float) $earlier->sum($f); // refunds are negative
            $ratio = min(1.0, $gross / max(0.01, $left('subtotal')));
            $part = fn (string $f) => -round($left($f) * $ratio, 2);

            $methods = $original->payments()->pluck('method')->push('cash')->unique()->all();
            $method = $method ?: ($original->payments()->orderByDesc('amount')->value('method') ?? 'cash');
            if (!in_array($method, $methods, true)) {
                throw ValidationException::withMessages(['method' => 'Pilih pengembalian lewat tunai atau cara bayar asli.']);
            }
            $shift = $this->openShiftOf($original->outlet_id);
            if ($method === 'cash' && !$shift) {
                throw ValidationException::withMessages(['method' => 'Retur tunai perlu shift yang sedang buka di outlet ini (uangnya keluar dari laci).']);
            }

            $total = $part('total');
            $refund = new Sale([
                'refund_of' => $original->id, 'outlet_id' => $original->outlet_id, 'user_id' => $user->id, 'shift_id' => $shift?->id, 'status' => 'paid',
                'subtotal' => $part('subtotal'), 'discount' => $part('discount'), 'service' => $part('service'), 'tax' => $part('tax'), 'total' => $total,
                'service_rate' => $original->service_rate, 'tax_name' => $original->tax_name, 'tax_rate' => $original->tax_rate, 'tax_included' => $original->tax_included,
                'discount_label' => $original->discount > 0 ? $original->discount_label : null,
                'paid' => $total, 'change' => 0, 'note' => mb_substr('Retur ' . $original->number . ': ' . $reason, 0, 255), 'paid_at' => now(),
            ]);
            $this->saveWithNumber($refund, 'RTR');
            Payment::create(['sale_id' => $refund->id, 'method' => $method, 'amount' => $total]);

            foreach ($picked as [$item, $qty]) {
                $share = $qty / $item->qty;
                $line = SaleItem::create([
                    'sale_id' => $refund->id, 'product_id' => $item->product_id, 'refund_item_id' => $item->id, 'name' => $item->name,
                    'qty' => -$qty, 'price' => $item->price, 'cost' => $restock ? $item->cost : 0, 'total' => -round($qty * $item->price, 2), 'note' => $item->note,
                ]);
                $restock && $this->stock->consume($original->outlet_id, $item->product, -$qty, $refund->number, 'refund');
                foreach ($item->toppings as $t) {
                    $tq = round($t->qty * $share, 3);
                    SaleItem::create([
                        'sale_id' => $refund->id, 'product_id' => $t->product_id, 'parent_id' => $line->id, 'name' => $t->name,
                        'qty' => -$tq, 'price' => $t->price, 'cost' => $restock ? $t->cost : 0, 'total' => -round($t->total * $share, 2),
                    ]);
                    $restock && $this->stock->consume($original->outlet_id, $t->product, -$tq, $refund->number, 'refund');
                }
            }
            return $refund->fresh(['items', 'payments']);
        });
    }

    // --- pieces ---------------------------------------------------------------------------------

    private function assertOutlet(User $user, int $outletId): void
    {
        if (!in_array($outletId, $user->outletIds(), true)) {
            throw ValidationException::withMessages(['outlet' => 'Anda tidak bekerja di outlet ini.']);
        }
    }

    private function requireShift(User $user, int $outletId): Shift
    {
        return $this->currentShift($user, $outletId)
            ?? throw ValidationException::withMessages(['shift' => 'Buka shift dulu sebelum berjualan.']);
    }

    /** Turn the cart into priced lines: [product, qty, price, cost, total, note, toppings[]]. */
    private function buildLines(array $items): array
    {
        if (!$items) {
            throw ValidationException::withMessages(['items' => 'Keranjang masih kosong.']);
        }
        $ids = collect($items)->flatMap(fn ($i) => array_merge([$i['product_id'] ?? 0], array_column($i['toppings'] ?? [], 'product_id')));
        $products = Product::with('toppings', 'recipeItems.ingredient.unit', 'recipeItems.unit')
            ->whereIn('id', $ids->filter()->unique())->where('is_active', true)->get()->keyBy('id');

        $lines = [];
        foreach (array_values($items) as $n => $item) {
            $product = $products[(int) ($item['product_id'] ?? 0)] ?? null;
            $qty = round((float) ($item['qty'] ?? 0), 3);
            if (!$product || $product->type !== 'menu') {
                throw ValidationException::withMessages(["items.$n" => 'Produk tidak dijual atau sudah nonaktif.']);
            }
            if ($qty <= 0 || $qty > self::MAX_QTY) {
                throw ValidationException::withMessages(["items.$n" => "Jumlah {$product->name} tidak sesuai."]);
            }
            $toppings = [];
            foreach ($item['toppings'] ?? [] as $t) {
                $topping = $products[(int) ($t['product_id'] ?? 0)] ?? null;
                $per = round((float) ($t['qty'] ?? 1), 3);
                if (!$topping || !$product->toppings->contains('id', $topping->id)) {
                    throw ValidationException::withMessages(["items.$n" => "Topping itu tidak tersedia untuk {$product->name}."]);
                }
                if ($per <= 0 || $per > self::MAX_QTY) {
                    throw ValidationException::withMessages(["items.$n" => "Jumlah topping {$topping->name} tidak sesuai."]);
                }
                $tq = round($qty * $per, 3);
                $toppings[] = ['product' => $topping, 'qty' => $tq, 'price' => $topping->price, 'cost' => $topping->unitCost(), 'total' => round($tq * $topping->price, 2)];
            }
            $own = round($qty * $product->price, 2);
            $lines[] = [
                'product' => $product, 'qty' => $qty, 'price' => $product->price, 'cost' => $product->unitCost(),
                'note' => mb_substr(trim((string) ($item['note'] ?? '')), 0, 191) ?: null,
                'toppings' => $toppings,
                'total' => round($own + array_sum(array_column($toppings, 'total')), 2), // menu with its toppings
            ];
        }
        return $lines;
    }

    /** Sale fields for service and tax at this outlet: takeaway, rates, amounts and the total. */
    private function charged(int $outletId, float $base, bool $takeaway, ?bool $service = null, ?bool $tax = null): array
    {
        $outlet = Outlet::findOrFail($outletId);
        $c = Charges::for($outlet, $base, $takeaway, $service === null ? null : (bool) $service, $tax === null ? null : (bool) $tax);
        return [
            'takeaway' => $takeaway, 'service_rate' => $c['service_rate'], 'service' => $c['service'],
            'tax_name' => $c['tax_rate'] > 0 ? $outlet->tax_name : null, 'tax_rate' => $c['tax_rate'], 'tax' => $c['tax'],
            'tax_included' => $c['tax_included'], 'total' => $c['total'],
        ];
    }

    /**
     * The discount of a sale: a promo the owner prepared (anyone may use it), or a manual one by
     * percent or rupiah. Manual: owners and admins give any amount; a cashier needs a reason and,
     * above the limit in Pengaturan, a supervisor's PIN (only from the Usaha package up).
     * @return array{0: float, 1: array, 2: ?User} amount, columns for the sale, who approved (if someone else)
     */
    private function discount(User $user, int $outletId, array $data, float $subtotal): array
    {
        $info = ['promo_id' => null, 'discount_label' => null, 'discount_reason' => null];
        if (!empty($data['promo_id'])) {
            $promo = Promo::find($data['promo_id']);
            if ($error = $promo ? $promo->problem($subtotal, $outletId) : 'Promo tidak ditemukan.') {
                throw ValidationException::withMessages(['discount' => $error]);
            }
            return [$promo->amountFor($subtotal), ['promo_id' => $promo->id, 'discount_label' => mb_substr($promo->name, 0, 60)] + $info, null];
        }

        $pct = (float) ($data['discount_percent'] ?? 0);
        $amount = $pct > 0 ? round($subtotal * $pct / 100, 2) : round((float) ($data['discount'] ?? 0), 2);
        if ($pct < 0 || $pct > 100 || $amount < 0 || $amount > $subtotal) {
            throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh minus atau melebihi total belanja.']);
        }
        if ($amount == 0) {
            return [0.0, $info, null];
        }
        $reason = trim((string) ($data['discount_reason'] ?? '')) ?: null;
        $approver = null;
        if (!$user->can('pos.discount')) {
            if (!Plan::has('approvals')) {
                throw ValidationException::withMessages(['discount' => 'Anda tidak punya izin memberi diskon.']);
            }
            if (!$reason) {
                throw ValidationException::withMessages(['discount' => 'Tulis alasan diskon.']);
            }
            if ($amount / $subtotal * 100 > (float) Setting::get('discount_limit_pct') + 0.0001) {
                $approver = $this->approvals->resolve($user, 'pos.discount', $outletId, $data['discount_pin'] ?? null, 'discount');
            }
        }
        $label = $pct > 0 ? 'Diskon ' . rtrim(rtrim(number_format($pct, 2, ',', ''), '0'), ',') . '%' : 'Diskon';
        return [$amount, ['discount_label' => $label, 'discount_reason' => $reason ? mb_substr($reason, 0, 120) : null] + $info, $approver];
    }

    /** @return array{0: array, 1: float, 2: float} payments as stored (cash after change), paid, change */
    private function payments(array $payments, float $total): array
    {
        $allowed = Setting::paymentMethods();
        $rows = [];
        foreach ($payments as $p) {
            $method = (string) ($p['method'] ?? '');
            $amount = round((float) ($p['amount'] ?? 0), 2);
            if (!in_array($method, $allowed, true)) {
                throw ValidationException::withMessages(['payments' => 'Metode bayar itu tidak diterima di usaha ini.']);
            }
            if ($amount <= 0) {
                continue;
            }
            $rows[$method] = ($rows[$method] ?? 0) + $amount;
        }
        $paid = round(array_sum($rows), 2);
        if ($paid + 0.001 < $total) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran kurang dari total.']);
        }
        $change = round($paid - $total, 2);
        if ($change > 0 && $change > ($rows['cash'] ?? 0) + 0.001) {
            throw ValidationException::withMessages(['payments' => 'Kembalian hanya bisa dari uang tunai. Periksa jumlah non-tunai.']);
        }
        if ($change > 0) {
            $rows['cash'] = round($rows['cash'] - $change, 2);
        }
        $stored = [];
        foreach ($rows as $method => $amount) {
            if ($amount > 0) {
                $stored[] = ['method' => $method, 'amount' => $amount];
            }
        }
        if (!$stored && $total > 0) {
            throw ValidationException::withMessages(['payments' => 'Pilih cara bayar.']);
        }
        return [$stored, $paid, $change];
    }

    /** Paying with dynamic QRIS needs a charge of this outlet that the provider reported paid, for exactly that amount, not spent yet. */
    private function checkQris(int $outletId, mixed $qrisId, array $payments): void
    {
        $amount = round((float) collect($payments)->where('method', 'qris_dinamis')->sum('amount'), 2);
        if ($amount <= 0) {
            return;
        }
        $q = $qrisId ? QrisPayment::find($qrisId) : null;
        if (!$q || $q->outlet_id !== $outletId || !$q->isPaid()) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran QRIS dinamis belum diterima. Buat kode QR dan tunggu sampai lunas.']);
        }
        if ($q->sale_id) {
            throw ValidationException::withMessages(['payments' => 'Pembayaran QRIS ini sudah dipakai di penjualan lain.']);
        }
        if (abs($amount - $q->requested_amount) > 0.005) {
            throw ValidationException::withMessages(['payments' => 'Nominal QRIS tidak sama dengan kode yang dibayar pelanggan (Rp' . number_format($q->requested_amount, 0, ',', '.') . ').']);
        }
    }

    private function openBillToReplace(int $outletId, mixed $saleId): ?Sale
    {
        if (!$saleId) {
            return null;
        }
        $sale = Sale::whereKey((int) $saleId)->lockForUpdate()->first();
        if (!$sale || $sale->status !== 'open' || $sale->outlet_id !== $outletId) {
            throw ValidationException::withMessages(['sale_id' => 'Open bill ini sudah dibayar, dihapus, atau milik outlet lain.']);
        }
        $sale->items()->delete();
        return $sale;
    }

    /** Numbers like INV-261110-00042: date for people, id for uniqueness. */
    private function saveWithNumber(Sale $sale, string $prefix = 'INV'): void
    {
        if (!$sale->exists) {
            $sale->number = 'TMP-' . uniqid('', true);
            $sale->save();
            $sale->number = $prefix . '-' . now()->format('ymd') . '-' . str_pad((string) $sale->id, 5, '0', STR_PAD_LEFT);
        }
        $sale->save();
    }

    private function writeLines(Sale $sale, array $lines): void
    {
        foreach ($lines as $line) {
            $parent = SaleItem::create([
                'sale_id' => $sale->id, 'product_id' => $line['product']->id, 'name' => $line['product']->name,
                'qty' => $line['qty'], 'price' => $line['price'], 'cost' => $line['cost'],
                'total' => round($line['qty'] * $line['price'], 2), 'note' => $line['note'],
            ]);
            foreach ($line['toppings'] as $t) {
                SaleItem::create([
                    'sale_id' => $sale->id, 'product_id' => $t['product']->id, 'parent_id' => $parent->id, 'name' => $t['product']->name,
                    'qty' => $t['qty'], 'price' => $t['price'], 'cost' => $t['cost'], 'total' => $t['total'],
                ]);
            }
        }
    }
}
