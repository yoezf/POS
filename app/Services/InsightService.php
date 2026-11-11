<?php

namespace App\Services;

use App\Models\DeletedBill;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\Stock;
use App\Models\Unit;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** What the owner should look at: thin margins, cashier patterns, what to buy, and the day in one message. */
class InsightService
{
    public function __construct(private ReportService $reports)
    {
    }

    /**
     * Margin of every sold item with a known HPP, now and on average over the last 30 days of sales.
     * shortcut: margin is taken on the menu price; for outlets whose prices include tax it reads a bit high.
     */
    public function margins(): Collection
    {
        $min = (float) Setting::get('margin_min', 60);
        $maxDrop = (float) Setting::get('margin_drop', 5);
        $avgCost = SaleItem::query()->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'paid')->where('sales.paid_at', '>=', now()->subDays(30))
            ->groupBy('sale_items.product_id')
            ->selectRaw('sale_items.product_id, SUM(sale_items.qty * sale_items.cost) / SUM(sale_items.qty) as avg_cost')
            ->pluck('avg_cost', 'product_id');

        return Product::with('recipeItems.ingredient.unit', 'recipeItems.unit')
            ->whereIn('type', ['menu', 'topping'])->where('is_active', true)->where('price', '>', 0)->get()
            ->map(function (Product $p) use ($avgCost, $min, $maxDrop) {
                $cost = $p->unitCost();
                $margin = ($p->price - $cost) / $p->price * 100;
                $before = isset($avgCost[$p->id]) ? ($p->price - (float) $avgCost[$p->id]) / $p->price * 100 : null;
                return (object) [
                    'id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'cost' => $cost, 'margin' => $margin, 'before' => $before,
                    'low' => $margin < $min, 'dropped' => $before !== null && $before - $margin >= $maxDrop,
                ];
            })
            ->filter(fn ($m) => $m->cost > 0) // no HPP known: nothing to say
            ->values();
    }

    public function marginAlerts(): Collection
    {
        return $this->margins()->filter(fn ($m) => $m->low || $m->dropped)->sortBy('margin')->values();
    }

    /** Per cashier: sales, voids, discounts, deleted open bills, cash differences; with what looks off. */
    public function cashiers(array $outletIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $sales = Sale::whereIn('outlet_id', $outletIds);
        $paid = (clone $sales)->where('status', 'paid')->whereBetween('paid_at', $range)->groupBy('user_id')
            ->selectRaw('user_id, COALESCE(SUM(CASE WHEN refund_of IS NULL THEN 1 ELSE 0 END), 0) as n, SUM(total - tax) as net, SUM(CASE WHEN discount > 0 THEN 1 ELSE 0 END) as disc_n, SUM(discount) as disc')
            ->get()->keyBy('user_id');
        $voids = (clone $sales)->where('status', 'void')->whereBetween('voided_at', $range)->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as n, SUM(total) as total')->get()->keyBy('user_id');
        $deleted = DeletedBill::whereIn('outlet_id', $outletIds)->whereBetween('created_at', $range)->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as n, SUM(total) as total, SUM(CASE WHEN kitchen THEN 1 ELSE 0 END) as kitchen')->get()->keyBy('user_id');
        $shifts = Shift::whereIn('outlet_id', $outletIds)->whereNotNull('closed_at')->whereBetween('closed_at', $range)->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as n, SUM(counted_cash - expected_cash) as diff, SUM(CASE WHEN counted_cash < expected_cash THEN 1 ELSE 0 END) as short')
            ->get()->keyBy('user_id');

        $ids = collect([$paid, $voids, $deleted, $shifts])->flatMap(fn ($c) => $c->keys())->unique()->filter();
        $names = DB::table('users')->whereIn('id', $ids)->pluck('name', 'id');

        return $ids->map(function ($id) use ($paid, $voids, $deleted, $shifts, $names) {
            $r = (object) [
                'name' => $names[$id] ?? '-', 'sales' => (int) ($paid[$id]->n ?? 0), 'net' => (float) ($paid[$id]->net ?? 0),
                'discountCount' => (int) ($paid[$id]->disc_n ?? 0), 'discount' => (float) ($paid[$id]->disc ?? 0),
                'voids' => (int) ($voids[$id]->n ?? 0), 'voidTotal' => (float) ($voids[$id]->total ?? 0),
                'deleted' => (int) ($deleted[$id]->n ?? 0), 'deletedTotal' => (float) ($deleted[$id]->total ?? 0), 'deletedKitchen' => (int) ($deleted[$id]->kitchen ?? 0),
                'shifts' => (int) ($shifts[$id]->n ?? 0), 'cashDiff' => (float) ($shifts[$id]->diff ?? 0), 'shortShifts' => (int) ($shifts[$id]->short ?? 0),
            ];
            $r->flags = array_values(array_filter([
                $r->voids && $r->voids / max(1, $r->sales + $r->voids) > 0.03 ? 'pembatalan di atas 3% transaksi' : null,
                $r->deletedKitchen ? "{$r->deletedKitchen} open bill dihapus setelah dikirim ke dapur" : null,
                $r->shortShifts >= 2 || $r->cashDiff <= -20000 ? 'kas sering kurang' : null,
                $r->discountCount && $r->discountCount / max(1, $r->sales) > 0.10 ? 'diskon di atas 10% transaksi' : null,
            ]));
            return $r;
        })->sortByDesc(fn ($r) => [count($r->flags), $r->sales])->values();
    }

    /** Items running out at an outlet, how much to buy for a week, grouped by the supplier last bought from. */
    public function shoppingList(int $outletId): Collection
    {
        $since = now()->subDays(14);
        $used = DB::table('stock_movements')->where('outlet_id', $outletId)->where('created_at', '>=', $since)
            ->whereIn('type', ['sale', 'void', 'refund', 'waste'])->groupBy('product_id')->selectRaw('product_id, -SUM(qty) as used')->pluck('used', 'product_id');
        $stock = Stock::where('outlet_id', $outletId)->pluck('qty', 'product_id');
        $lastSupplier = DB::table('purchase_items')->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->where('purchases.outlet_id', $outletId)->where('purchases.status', 'posted')
            ->orderBy('purchases.id')->get(['purchase_items.product_id', 'suppliers.name', 'suppliers.phone'])
            ->keyBy('product_id'); // ordered oldest first, so keyBy keeps the latest
        $halves = Unit::whereNotNull('base_id')->pluck('base_id')->unique()->all(); // Kg, Liter: buy in 0.5 steps

        return Product::with('unit')->where('is_active', true)->where('track_stock', true)->orderBy('name')->get()
            ->map(function (Product $p) use ($used, $stock, $lastSupplier, $halves) {
                $daily = max(0, (float) ($used[$p->id] ?? 0)) / 14;
                $qty = (float) ($stock[$p->id] ?? 0);
                $daysLeft = $daily > 0 ? $qty / $daily : null;
                $low = ($p->min_stock > 0 && $qty < $p->min_stock) || ($daysLeft !== null && $daysLeft < 3);
                $want = max($daily * 7 - $qty, $p->min_stock - $qty, 0);
                $want = in_array($p->unit_id, $halves) ? ceil($want * 2) / 2 : ceil($want);
                $s = $lastSupplier[$p->id] ?? null;
                return (object) ['name' => $p->name, 'unit' => $p->unit->name, 'stock' => $qty, 'daily' => $daily, 'daysLeft' => $daysLeft,
                    'low' => $low, 'buy' => $want, 'supplier' => $s->name ?? null, 'phone' => $s->phone ?? null];
            })
            ->filter(fn ($i) => $i->low && $i->buy > 0)
            ->groupBy(fn ($i) => $i->supplier ?? 'Belum pernah dibeli dari supplier');
    }

    /** The day of one outlet as a WhatsApp message. Lines with ⚠ appear only when there is something to see. */
    public function dailySummary(Outlet $outlet, CarbonInterface $day): string
    {
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $s = $this->reports->sales([$outlet->id], $day, $day);
        $lines = ['📊 ' . Setting::get('business_name') . ' – ' . $outlet->name . ', ' . $day->locale('id')->translatedFormat('l d/m/Y')];
        if (!$s['count']) {
            $lines[] = 'Tidak ada penjualan.';
        } else {
            $lines[] = "Penjualan bersih {$rp($s['net'])} ({$s['count']} transaksi, rata-rata {$rp($s['average'])})";
            $lines[] = $s['methods']->map(fn ($m) => "{$m->label} {$rp($m->amount)}")->implode(' · ');
            if ($s['tax'] > 0) {
                $lines[] = "Pajak dipungut {$rp($s['tax'])}";
            }
            if ($s['discount'] > 0) {
                $lines[] = "Diskon {$rp($s['discount'])}";
            }
        }
        foreach ($this->cashiers([$outlet->id], $day, $day) as $c) {
            if ($c->shortShifts || $c->cashDiff > 0) {
                $lines[] = '⚠ Selisih kas shift ' . $c->name . ': ' . ($c->cashDiff < 0 ? 'kurang ' : 'lebih ') . $rp(abs($c->cashDiff));
            }
            if ($c->voids) {
                $lines[] = "⚠ {$c->voids} pembatalan ({$rp($c->voidTotal)}) dari kasir {$c->name}";
            }
            if ($c->deleted) {
                $lines[] = "⚠ {$c->deleted} open bill dihapus oleh {$c->name}" . ($c->deletedKitchen ? " ({$c->deletedKitchen} sudah dikirim ke dapur)" : '');
            }
        }
        foreach ($this->marginAlerts()->take(3) as $m) {
            $lines[] = '⚠ Margin ' . $m->name . ' ' . number_format($m->margin, 0) . '%' . ($m->dropped ? ' (turun dari ' . number_format($m->before, 0) . '%)' : '');
        }
        if ($s['count']) {
            $top = $this->reports->bestSellers([$outlet->id], $day, $day, 3);
            $lines[] = 'Terlaris: ' . $top->map(fn ($i) => $i->name . ' (' . rtrim(rtrim(number_format($i->qty, 2, ',', ''), '0'), ',') . ')')->implode(', ');
        }
        $low = $this->shoppingList($outlet->id)->flatten(1)->pluck('name');
        if ($low->isNotEmpty()) {
            $lines[] = 'Stok menipis: ' . $low->take(6)->implode(', ') . ($low->count() > 6 ? ' +' . ($low->count() - 6) . ' lagi' : '');
        }
        return implode("\n", $lines);
    }
}
