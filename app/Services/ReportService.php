<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\StockCount;
use App\Models\Waste;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Read-only numbers for the reports and the dashboard. Only paid sales count; open bills and
 * voided sales are left out. Days are inclusive: from 00:00 of $from to 23:59:59 of $to.
 */
class ReportService
{
    private function paid(array $outletIds, CarbonInterface $from, CarbonInterface $to): Builder
    {
        return Sale::query()->where('status', 'paid')->whereIn('outlet_id', $outletIds)
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    private function range(CarbonInterface $from, CarbonInterface $to): array
    {
        return [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
    }

    /** Totals, per day, per payment method and voids. */
    public function sales(array $outletIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $t = $this->paid($outletIds, $from, $to)
            // Tax is collected for the regency, so it is not part of the sales; service is the business's own income.
            ->selectRaw('COALESCE(SUM(CASE WHEN refund_of IS NULL THEN 1 ELSE 0 END), 0) as n, COALESCE(SUM(subtotal), 0) as gross, COALESCE(SUM(discount), 0) as discount,
                COALESCE(SUM(total - tax), 0) as net, COALESCE(SUM(tax), 0) as tax, COALESCE(SUM(service), 0) as service')
            ->toBase()->first();

        $days = $this->paid($outletIds, $from, $to)
            ->selectRaw('DATE(paid_at) as day, COALESCE(SUM(CASE WHEN refund_of IS NULL THEN 1 ELSE 0 END), 0) as n, SUM(discount) as discount, SUM(total - tax) as net')
            ->groupByRaw('DATE(paid_at)')->orderBy('day')->toBase()->get();

        $methods = Payment::query()->whereIn('sale_id', $this->paid($outletIds, $from, $to)->select('id'))
            ->selectRaw('method, COUNT(DISTINCT sale_id) as n, SUM(amount) as amount')
            ->groupBy('method')->orderByDesc('amount')->toBase()->get()
            ->map(fn ($m) => (object) ['label' => Setting::PAYMENT_METHODS[$m->method] ?? $m->method, 'n' => (int) $m->n, 'amount' => (float) $m->amount]);

        $voids = Sale::query()->where('status', 'void')->whereIn('outlet_id', $outletIds)
            ->whereBetween('voided_at', $this->range($from, $to))
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(total), 0) as total')->toBase()->first();

        $n = (int) $t->n;
        return [
            'count' => $n,
            'gross' => (float) $t->gross,
            'discount' => (float) $t->discount,
            'net' => (float) $t->net,
            'tax' => (float) $t->tax,
            'service' => (float) $t->service,
            'average' => $n ? (float) $t->net / $n : 0.0,
            'days' => $days->map(fn ($d) => (object) ['day' => $d->day, 'n' => (int) $d->n, 'discount' => (float) $d->discount, 'net' => (float) $d->net]),
            'methods' => $methods,
            'voidCount' => (int) $voids->n,
            'voidTotal' => (float) $voids->total,
        ];
    }

    /** Net sales and transactions per day from $from to $to, days without sales included as zero. */
    public function daily(array $outletIds, CarbonInterface $from, CarbonInterface $to): Collection
    {
        $rows = $this->paid($outletIds, $from, $to)
            ->selectRaw('DATE(paid_at) as day, COALESCE(SUM(CASE WHEN refund_of IS NULL THEN 1 ELSE 0 END), 0) as n, SUM(total - tax) as net')
            ->groupByRaw('DATE(paid_at)')->toBase()->get()->keyBy('day');
        $out = collect();
        for ($d = $from->copy()->startOfDay(); $d->lte($to); $d->addDay()) {
            $r = $rows[$d->toDateString()] ?? null;
            $out->push((object) ['day' => $d->copy(), 'n' => (int) ($r->n ?? 0), 'net' => (float) ($r->net ?? 0)]);
        }
        return $out;
    }

    /** Transactions and net sales per hour of one day: [hour => {n, net}] for every hour that had any. */
    public function hourly(array $outletIds, CarbonInterface $day): Collection
    {
        $hour = DB::connection()->getDriverName() === 'sqlite' ? "CAST(strftime('%H', paid_at) AS INTEGER)" : 'HOUR(paid_at)';
        return $this->paid($outletIds, $day, $day)
            ->selectRaw("$hour as h, COALESCE(SUM(CASE WHEN refund_of IS NULL THEN 1 ELSE 0 END), 0) as n, SUM(total - tax) as net")
            ->groupByRaw($hour)->toBase()->get()
            ->mapWithKeys(fn ($r) => [(int) $r->h => (object) ['n' => (int) $r->n, 'net' => (float) $r->net]]);
    }

    /** Net sales (without tax) paid between two exact moments, e.g. yesterday up to this hour. */
    public function netBetween(array $outletIds, CarbonInterface $from, CarbonInterface $to): float
    {
        return (float) Sale::query()->where('status', 'paid')->whereIn('outlet_id', $outletIds)->whereBetween('paid_at', [$from, $to])
            ->selectRaw('COALESCE(SUM(total - tax), 0) as n')->toBase()->value('n');
    }

    /** Items sold, most first. Revenue is before the bill discount. */
    public function bestSellers(array $outletIds, CarbonInterface $from, CarbonInterface $to, ?int $limit = null): Collection
    {
        return SaleItem::query()
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->whereIn('sale_items.sale_id', $this->paid($outletIds, $from, $to)->select('id'))
            ->selectRaw('sale_items.product_id, MAX(sale_items.name) as name, MAX(categories.name) as category, MAX(products.type) as type,
                SUM(sale_items.qty) as qty, SUM(sale_items.total) as revenue, SUM(sale_items.qty * sale_items.cost) as cost')
            ->groupBy('sale_items.product_id')->orderByDesc('qty')->orderByDesc('revenue')
            ->when($limit, fn ($q) => $q->limit($limit))
            ->toBase()->get()
            ->map(fn ($r) => (object) [
                'name' => $r->name, 'category' => $r->category, 'topping' => $r->type === 'topping',
                'qty' => (float) $r->qty, 'revenue' => (float) $r->revenue, 'cost' => (float) $r->cost,
                'profit' => (float) $r->revenue - (float) $r->cost,
            ]);
    }

    /**
     * Simple profit: net sales - HPP of what was sold = gross profit; then minus barang keluar and
     * plus the stock count difference (negative when stock went missing).
     */
    public function profit(array $outletIds, CarbonInterface $from, CarbonInterface $to): array
    {
        $sums = $this->paid($outletIds, $from, $to)->selectRaw('COALESCE(SUM(total - tax), 0) as net, COALESCE(SUM(tax), 0) as tax')->toBase()->first();
        $net = (float) $sums->net;
        $hpp = (float) SaleItem::query()->whereIn('sale_id', $this->paid($outletIds, $from, $to)->select('id'))
            ->selectRaw('COALESCE(SUM(qty * cost), 0) as c')->toBase()->value('c');
        $waste = (float) Waste::query()->whereIn('outlet_id', $outletIds)->whereBetween('created_at', $this->range($from, $to))->sum('value');
        $countDiff = (float) StockCount::query()->whereIn('outlet_id', $outletIds)->whereBetween('created_at', $this->range($from, $to))->sum('value_difference');
        $gross = $net - $hpp;
        $profit = $gross - $waste + $countDiff;
        $expenseRows = \App\Models\Expense::query()->join('expense_categories as c', 'c.id', '=', 'expenses.category_id')->whereIn('expenses.outlet_id', $outletIds)
            ->whereBetween('expenses.spent_on', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->whereNull('expenses.deleted_at')
            ->groupBy('c.name')->orderByDesc('total')->selectRaw('c.name, SUM(expenses.amount) as total')->get()->map(fn ($r) => (object) ['name' => $r->name, 'total' => (float) $r->total]);
        $expenses = (float) $expenseRows->sum('total');

        return [
            'net' => $net, 'tax' => (float) $sums->tax, 'hpp' => $hpp, 'gross' => $gross, 'waste' => $waste, 'countDiff' => $countDiff, 'profit' => $profit,
            'expenses' => $expenses, 'expenseRows' => $expenseRows, 'netProfit' => $profit - $expenses,
            'netMargin' => $net > 0 ? ($profit - $expenses) / $net * 100 : 0.0,
            'grossMargin' => $net > 0 ? $gross / $net * 100 : 0.0,
            'margin' => $net > 0 ? $profit / $net * 100 : 0.0,
        ];
    }
}
