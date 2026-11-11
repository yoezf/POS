<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Sales, best sellers and profit for a date range and one or all of the user's outlets; each can be downloaded as CSV. */
class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function sales(Request $request)
    {
        $f = $this->filters($request);
        $r = $this->reports->sales($f['outletIds'], $f['from'], $f['to']);
        if ($request->input('unduh') === 'csv') {
            return $this->csv('penjualan', $f, ['Tanggal', 'Transaksi', 'Diskon', 'Penjualan bersih'],
                $r['days']->map(fn ($d) => [$d->day, $d->n, $this->num($d->discount), $this->num($d->net)]));
        }
        return view('reports.sales', $f + ['r' => $r]);
    }

    public function items(Request $request)
    {
        $f = $this->filters($request);
        $items = $this->reports->bestSellers($f['outletIds'], $f['from'], $f['to']);
        if ($request->input('unduh') === 'csv') {
            return $this->csv('menu-terlaris', $f, ['Produk', 'Kategori', 'Jumlah', 'Penjualan', 'HPP', 'Laba kotor'],
                $items->map(fn ($i) => [$this->text($i->name), $this->text($i->category), $this->num($i->qty, 3), $this->num($i->revenue), $this->num($i->cost), $this->num($i->profit)]));
        }
        return view('reports.items', $f + ['items' => $items]);
    }

    public function profit(Request $request)
    {
        $f = $this->filters($request);
        $p = $this->reports->profit($f['outletIds'], $f['from'], $f['to']);
        if ($request->input('unduh') === 'csv') {
            return $this->csv('laba-rugi', $f, ['Pos', 'Nilai'], [
                ['Penjualan bersih', $this->num($p['net'])], ['HPP terjual', $this->num(-$p['hpp'])], ['Laba kotor', $this->num($p['gross'])],
                ['Barang keluar', $this->num(-$p['waste'])], ['Selisih hitung stok', $this->num($p['countDiff'])], ['Laba sebelum biaya operasional', $this->num($p['profit'])],
                ...$p['expenseRows']->map(fn ($e) => ['Biaya: ' . $this->text($e->name), $this->num(-$e->total)])->all(),
                ['Laba bersih', $this->num($p['netProfit'])],
            ]);
        }
        return view('reports.profit', $f + ['p' => $p]);
    }

    /** ?outlet= (an id, or "semua") and ?dari=&sampai= (Y-m-d); default: all my outlets, this month up to today. */
    private function filters(Request $request): array
    {
        $allowed = $request->user()->outletIds();
        abort_if(!$allowed, 403, 'Belum ada outlet aktif.');
        $outlets = Outlet::whereIn('id', $allowed)->orderBy('name')->get();
        $pick = $request->input('outlet', 'semua');
        if ($pick !== 'semua') {
            abort_unless(in_array((int) $pick, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        }

        $to = $this->day($request->input('sampai')) ?? today();
        $from = $this->day($request->input('dari')) ?? $to->copy()->startOfMonth();
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > 366) {
            $from = $to->copy()->subDays(366); // keep one query from scanning years of sales
        }
        $limited = false;
        if (!\App\Support\Plan::has('reports') && $from->lt($oldest = today()->subDays(29))) {
            [$from, $limited] = [$oldest, true]; // Gratis: the last 30 days
            $to = $to->max($from);
        }

        return [
            'outlets' => $outlets,
            'outlet' => $pick === 'semua' ? 'semua' : (int) $pick,
            'outletIds' => $pick === 'semua' ? $allowed : [(int) $pick],
            'from' => $from,
            'to' => $to,
            'limited' => $limited,
        ];
    }

    private function day(?string $v): ?Carbon
    {
        if (!$v || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $v);
        } catch (\Throwable) {
            return null;
        }
    }

    /** Text a spreadsheet must not run as a formula. */
    private function text(?string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
    }

    /** Numbers for Indonesian Excel: no thousands separator, decimal comma. */
    private function num(float $v, int $decimals = 0): string
    {
        $s = number_format($v, $decimals, ',', '');
        return $decimals ? (rtrim(rtrim($s, '0'), ',') ?: '0') : $s;
    }

    /** Semicolon CSV with a BOM, so Excel set to Indonesian opens it in columns with the right characters. */
    private function csv(string $name, array $f, array $header, iterable $rows): StreamedResponse
    {
        $file = $name . '-' . $f['from']->format('Ymd') . '-' . $f['to']->format('Ymd') . '.csv';
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $header, ';');
            foreach ($rows as $row) {
                fputcsv($out, $row, ';');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
