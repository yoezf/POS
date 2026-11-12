<?php

namespace App\Services\Ai;

use App\Models\Outlet;
use App\Models\User;
use App\Services\InsightService;
use App\Services\ReportService;
use Carbon\Carbon;
use InvalidArgumentException;

/**
 * What the AI may read: the same reports as the report pages, for the outlets and under the permissions of
 * the person asking. Read only, and every figure comes from ReportService/InsightService (the model never
 * adds anything up). Each tool returns what the model reads (JSON), the table shown under the answer, and a
 * source line so the figures can be checked.
 */
class ReportTools
{
    private const MAX_DAYS = 366;

    /** Report types a PDF/Excel can be made of: title and the tools whose tables it holds. */
    private const FILES = [
        'penjualan' => ['Laporan Penjualan', ['ringkasan_penjualan', 'menu_terlaris']],
        'menu_terlaris' => ['Laporan Menu Terlaris', ['menu_terlaris']],
        'laba_rugi' => ['Laporan Laba Rugi', ['laba_rugi']],
        'pengawasan_kasir' => ['Laporan Pengawasan Kasir', ['pengawasan_kasir']],
        'stok_menipis' => ['Daftar Belanja (stok menipis)', ['stok_menipis']],
    ];

    public function __construct(private ReportService $reports, private InsightService $insights, private ReportExporter $exporter, private KnowledgeBase $guide)
    {
    }

    /** The tools this user may call, in the shape AiProvider wants. */
    public function definitions(User $user): array
    {
        $range = [
            'dari' => ['type' => 'string', 'description' => 'Tanggal awal, format YYYY-MM-DD.'],
            'sampai' => ['type' => 'string', 'description' => 'Tanggal akhir, format YYYY-MM-DD (boleh sama dengan dari).'],
            'outlet' => ['type' => 'string', 'description' => 'Nama outlet, atau "semua" (bawaan).'],
        ];
        $schema = fn (array $extra = []) => ['type' => 'object', 'properties' => $range + $extra, 'required' => ['dari', 'sampai']];

        $all = [
            ['daftar_outlet', null, 'Daftar outlet yang boleh dilihat pengguna ini. Panggil bila ragu nama outlet.', ['type' => 'object', 'properties' => new \stdClass()]],
            ['ringkasan_penjualan', 'reports.sales', 'Ringkasan penjualan pada rentang tanggal: transaksi, penjualan bersih, diskon, pajak, rata-rata, pembatalan, metode bayar, dan penjualan per hari.', $schema()],
            ['menu_terlaris', 'reports.sales', 'Menu terlaris pada rentang tanggal: jumlah terjual, penjualan, dan laba kotor per menu.', $schema(['batas' => ['type' => 'integer', 'description' => 'Berapa menu teratas (1-30, bawaan 10).']])],
            ['laba_rugi', 'reports.finance', 'Laba rugi: penjualan bersih, HPP, laba kotor, barang keluar, selisih stok, biaya operasional per kategori, dan laba bersih.', $schema()],
            ['pengawasan_kasir', 'reports.finance', 'Pengawasan kasir: transaksi, pembatalan, diskon, open bill yang dihapus, selisih kas, dan tanda yang janggal per kasir.', $schema()],
            ['stok_menipis', 'purchases.manage', 'Bahan yang menipis dan perlu dibeli, dikelompokkan per supplier, per outlet. Tanpa rentang tanggal.', ['type' => 'object', 'properties' => ['outlet' => $range['outlet']]]],
            ['cari_panduan', null, 'Mencari jawaban di panduan sistem Hormone Growth: cara memakai fitur, aturan, paket dan izin. Panggil untuk setiap pertanyaan tentang cara kerja atau isi sistem.',
                ['type' => 'object', 'properties' => ['pertanyaan' => ['type' => 'string', 'description' => 'Pertanyaan atau kata kunci, mis. "cara retur sebagian".']], 'required' => ['pertanyaan']]],
            ['buat_laporan', null, 'Membuat berkas laporan PDF atau Excel untuk diunduh. Panggil hanya bila pengguna meminta berkas. Isi berkas diambil sistem dari laporan, bukan dari tulisanmu. Untuk stok_menipis, dari dan sampai boleh dikosongkan.',
                $schema([
                    'jenis' => ['type' => 'string', 'enum' => array_keys(self::FILES), 'description' => 'penjualan (ringkasan + menu terlaris), menu_terlaris, laba_rugi, pengawasan_kasir, atau stok_menipis.'],
                    'format' => ['type' => 'string', 'enum' => ['pdf', 'excel']],
                    'catatan' => ['type' => 'string', 'description' => 'Opsional, khusus PDF: 2 sampai 4 kalimat temuan penting, hanya dari angka yang sudah kamu baca lewat alat laporan. Maksimal 600 karakter.'],
                ]) + ['required' => ['jenis', 'format']]],
        ];

        $out = [];
        foreach ($all as [$name, $permission, $description, $inputSchema]) {
            if (!$permission || $user->can($permission)) {
                $out[] = ['name' => $name, 'description' => $description, 'schema' => $inputSchema];
            }
        }
        return $out;
    }

    /**
     * @return array{output: string, table: ?array, source: string, file: ?array}
     * @throws InvalidArgumentException a problem with the question's parameters, worded for the model to relay
     */
    public function run(User $user, string $name, array $input): array
    {
        $needs = ['cari_panduan' => null, 'buat_laporan' => null, 'ringkasan_penjualan' => 'reports.sales', 'menu_terlaris' => 'reports.sales', 'laba_rugi' => 'reports.finance',
            'pengawasan_kasir' => 'reports.finance', 'stok_menipis' => 'purchases.manage', 'daftar_outlet' => null];
        if (!array_key_exists($name, $needs)) {
            throw new InvalidArgumentException("Alat $name tidak ada.");
        }
        if ($needs[$name] && !$user->can($needs[$name])) {
            throw new InvalidArgumentException('Pengguna ini tidak punya izin untuk laporan itu.');
        }
        return $this->{'tool' . str_replace('_', '', ucwords($name, '_'))}($user, $input);
    }

    // --- tools --------------------------------------------------------------------------------------

    private function toolCariPanduan(User $user, array $in): array
    {
        $hits = $this->guide->search((string) ($in['pertanyaan'] ?? ''));
        if (!$hits) {
            return $this->result(['hasil' => 'Tidak ada bagian panduan yang cocok. Katakan terus terang bahwa hal itu tidak ada di panduan dan jangan menebak. Sarankan membuka menu Panduan atau bertanya ke penyedia sistem.'], null, 'Panduan sistem: tidak ada yang cocok');
        }
        return $this->result(['bagian' => $hits, 'catatan' => 'Jawab hanya dari bagian ini. Sebut nama bagian yang dipakai.'], null, 'Panduan sistem: ' . implode('; ', array_column($hits, 'title')));
    }

    private function toolBuatLaporan(User $user, array $in): array
    {
        $type = (string) ($in['jenis'] ?? '');
        if (!isset(self::FILES[$type])) {
            throw new InvalidArgumentException('Jenis laporan tidak dikenal. Pilih: ' . implode(', ', array_keys(self::FILES)) . '.');
        }
        [$title, $tools] = self::FILES[$type];
        $in += ['dari' => today()->toDateString(), 'sampai' => today()->toDateString()];
        if ($type === 'stok_menipis') {
            $period = 'per ' . today()->format('d/m/Y');
        } else {
            [$from, $to] = $this->range($in);
            $period = $this->rangeText($from, $to);
        }

        $tables = [];
        $outlet = '';
        foreach ($tools as $tool) {
            $r = $this->run($user, $tool, $in);   // permissions are checked per report here too
            $r['table'] && $tables[] = $r['table'];
            $outlet = $outlet ?: ($this->outlets($user, $in['outlet'] ?? null)[1]);
        }
        $format = ($in['format'] ?? 'pdf') === 'excel' ? 'excel' : 'pdf';
        $file = $this->exporter->make($user, ['title' => $title, 'period' => $period, 'outlet' => $outlet, 'tables' => $tables], $format, $in['catatan'] ?? null);

        return $this->result(['hasil' => 'Berkas siap diunduh pengguna lewat tombol di bawah jawabanmu.', 'nama' => $file->name, 'format' => $file->format, 'berlaku_jam' => ReportExporter::KEEP_HOURS],
            null, "Berkas $title, $period, $outlet", ['id' => $file->id, 'name' => $file->name, 'format' => $file->format]);
    }

    private function toolDaftarOutlet(User $user, array $in): array
    {
        $names = $this->myOutlets($user)->pluck('name')->all();
        return $this->result(['outlet' => $names], null, 'Daftar outlet');
    }

    private function toolRingkasanPenjualan(User $user, array $in): array
    {
        [$ids, $label] = $this->outlets($user, $in['outlet'] ?? null);
        [$from, $to] = $this->range($in);
        $r = $this->reports->sales($ids, $from, $to);

        $data = [
            'rentang' => $this->rangeText($from, $to), 'outlet' => $label,
            'jumlah_transaksi' => $r['count'], 'penjualan_kotor' => $r['gross'], 'diskon' => $r['discount'], 'penjualan_bersih' => $r['net'],
            'pajak_dipungut' => $r['tax'], 'service' => $r['service'], 'rata_rata_per_transaksi' => round($r['average']),
            'dibatalkan' => ['jumlah' => $r['voidCount'], 'nilai' => $r['voidTotal']],
            'metode_bayar' => $r['methods']->map(fn ($m) => ['metode' => $m->label, 'transaksi' => $m->n, 'jumlah' => $m->amount])->values()->all(),
            'catatan' => 'Angka dalam rupiah. Penjualan bersih tidak termasuk pajak dan yang dibatalkan.',
        ];
        $table = $r['days']->count() <= 62
            ? $this->table('Penjualan per hari', ['Tanggal', 'Transaksi', 'Diskon', 'Penjualan bersih'],
                $r['days']->map(fn ($d) => [Carbon::parse($d->day)->format('d/m/Y'), $d->n, $this->rp($d->discount), $this->rp($d->net)])->all()
                , [['Total', $r['count'], $this->rp($r['discount']), $this->rp($r['net'])]])
            : $this->table('Per metode bayar', ['Metode', 'Transaksi', 'Jumlah'], $r['methods']->map(fn ($m) => [$m->label, $m->n, $this->rp($m->amount)])->all());
        if ($r['days']->count() <= 62) {
            $data['per_hari'] = $r['days']->map(fn ($d) => ['tanggal' => $d->day, 'transaksi' => $d->n, 'penjualan_bersih' => $d->net])->values()->all();
        }
        return $this->result($data, $table, "Laporan penjualan, {$this->rangeText($from, $to)}, $label");
    }

    private function toolMenuTerlaris(User $user, array $in): array
    {
        [$ids, $label] = $this->outlets($user, $in['outlet'] ?? null);
        [$from, $to] = $this->range($in);
        $limit = max(1, min(30, (int) ($in['batas'] ?? 10)));
        $items = $this->reports->bestSellers($ids, $from, $to)->reject(fn ($i) => $i->topping)->take($limit)->values();

        $rows = $items->map(fn ($i, $n) => [$n + 1, $i->name, $this->qty($i->qty), $this->rp($i->revenue), $this->rp($i->profit)])->all();
        return $this->result([
            'rentang' => $this->rangeText($from, $to), 'outlet' => $label,
            'menu' => $items->map(fn ($i) => ['nama' => $i->name, 'kategori' => $i->category, 'jumlah_terjual' => $i->qty, 'penjualan' => $i->revenue, 'laba_kotor' => $i->profit])->all(),
            'catatan' => 'Urut dari yang paling banyak terjual. Topping tidak dihitung.',
        ], $this->table('Menu terlaris', ['#', 'Menu', 'Terjual', 'Penjualan', 'Laba kotor'], $rows), "Menu terlaris, {$this->rangeText($from, $to)}, $label");
    }

    private function toolLabaRugi(User $user, array $in): array
    {
        [$ids, $label] = $this->outlets($user, $in['outlet'] ?? null);
        [$from, $to] = $this->range($in);
        $p = $this->reports->profit($ids, $from, $to);

        $rows = [
            ['Penjualan bersih', $this->rp($p['net'])], ['HPP yang terjual', $this->rp(-$p['hpp'])], ['Laba kotor', $this->rp($p['gross'])],
            ['Barang keluar', $this->rp(-$p['waste'])], ['Selisih hitung stok', $this->rp($p['countDiff'])], ['Laba sebelum biaya operasional', $this->rp($p['profit'])],
        ];
        foreach ($p['expenseRows'] as $e) {
            $rows[] = ['Biaya: ' . $e->name, $this->rp(-$e->total)];
        }
        $rows[] = ['Laba bersih', $this->rp($p['netProfit'])];

        return $this->result([
            'rentang' => $this->rangeText($from, $to), 'outlet' => $label,
            'penjualan_bersih' => $p['net'], 'hpp' => $p['hpp'], 'laba_kotor' => $p['gross'], 'margin_kotor_persen' => round($p['grossMargin'], 1),
            'barang_keluar' => $p['waste'], 'selisih_hitung_stok' => $p['countDiff'], 'laba_sebelum_biaya_operasional' => $p['profit'],
            'biaya_operasional' => $p['expenseRows']->map(fn ($e) => ['kategori' => $e->name, 'jumlah' => $e->total])->all(), 'total_biaya_operasional' => $p['expenses'],
            'laba_bersih' => $p['netProfit'], 'margin_bersih_persen' => round($p['netMargin'], 1),
            'catatan' => 'Angka dalam rupiah. Belum ada biaya operasional tercatat bila daftarnya kosong.',
        ], $this->table('Laba rugi', ['Pos', 'Nilai'], $rows), "Laba rugi, {$this->rangeText($from, $to)}, $label");
    }

    private function toolPengawasanKasir(User $user, array $in): array
    {
        [$ids, $label] = $this->outlets($user, $in['outlet'] ?? null);
        [$from, $to] = $this->range($in);
        $rows = $this->insights->cashiers($ids, $from, $to);

        return $this->result([
            'rentang' => $this->rangeText($from, $to), 'outlet' => $label,
            'kasir' => $rows->map(fn ($r) => ['nama' => $r->name, 'transaksi' => $r->sales, 'pembatalan' => $r->voids, 'nilai_pembatalan' => $r->voidTotal,
                'transaksi_berdiskon' => $r->discountCount, 'total_diskon' => $r->discount, 'bill_dihapus' => $r->deleted, 'bill_dihapus_setelah_ke_dapur' => $r->deletedKitchen,
                'selisih_kas' => $r->cashDiff, 'tanda' => $r->flags])->all(),
            'catatan' => 'Tanda bukan bukti kecurangan, hanya pola yang perlu diperiksa.',
        ], $this->table('Pengawasan kasir', ['Kasir', 'Transaksi', 'Batal', 'Diskon', 'Bill dihapus', 'Selisih kas', 'Tanda'],
            $rows->map(fn ($r) => [$r->name, $r->sales, $r->voids, $r->discountCount, $r->deleted, $this->rp($r->cashDiff), implode('; ', $r->flags) ?: '-'])->all()),
            "Pengawasan kasir, {$this->rangeText($from, $to)}, $label");
    }

    private function toolStokMenipis(User $user, array $in): array
    {
        [$ids, $label] = $this->outlets($user, $in['outlet'] ?? null);
        $data = $tableRows = [];
        foreach (array_slice($ids, 0, 5) as $id) {
            $outlet = Outlet::find($id);
            foreach ($this->insights->shoppingList($id) as $supplier => $items) {
                foreach ($items as $i) {
                    $data[] = ['outlet' => $outlet->name, 'bahan' => $i->name, 'satuan' => $i->unit, 'stok' => round($i->stock, 3),
                        'sisa_hari' => $i->daysLeft === null ? null : round($i->daysLeft, 1), 'perlu_dibeli' => $i->buy, 'supplier' => $i->supplier];
                    $tableRows[] = [$outlet->name, $i->name, $this->qty($i->stock) . ' ' . $i->unit, $i->daysLeft === null ? '-' : round($i->daysLeft, 1) . ' hari', $this->qty($i->buy) . ' ' . $i->unit, $i->supplier ?? 'belum ada'];
                }
            }
        }
        return $this->result(['outlet' => $label, 'bahan' => $data, 'catatan' => 'Perlu dibeli = kebutuhan sekitar 7 hari dari pemakaian 14 hari terakhir.'],
            $this->table('Perlu dibeli', ['Outlet', 'Bahan', 'Stok', 'Sisa', 'Beli', 'Supplier'], $tableRows), "Stok menipis, $label");
    }

    // --- helpers ------------------------------------------------------------------------------------

    private function result(array $data, ?array $table, string $source, ?array $file = null): array
    {
        return ['output' => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'table' => $table, 'source' => $source, 'file' => $file];
    }

    private function table(string $title, array $columns, array $rows, array $footer = []): array
    {
        return ['title' => $title, 'columns' => $columns, 'rows' => array_values(array_merge($rows, $footer))];
    }

    private function myOutlets(User $user)
    {
        return Outlet::whereIn('id', $user->outletIds())->orderBy('name')->get();
    }

    /** @return array{0: list<int>, 1: string} outlet ids and a label */
    private function outlets(User $user, ?string $name): array
    {
        $mine = $this->myOutlets($user);
        if ($mine->isEmpty()) {
            throw new InvalidArgumentException('Belum ada outlet aktif.');
        }
        $name = trim((string) $name);
        if ($name === '' || strcasecmp($name, 'semua') === 0) {
            return [$mine->pluck('id')->all(), $mine->count() > 1 ? 'semua outlet' : $mine->first()->name];
        }
        $hit = $mine->first(fn ($o) => mb_stripos($o->name, $name) !== false);
        if (!$hit) {
            throw new InvalidArgumentException("Outlet \"$name\" tidak ditemukan. Outlet yang tersedia: " . $mine->pluck('name')->implode(', ') . '.');
        }
        return [[$hit->id], $hit->name];
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(array $in): array
    {
        $from = $this->day($in['dari'] ?? null);
        $to = $this->day($in['sampai'] ?? null);
        if (!$from || !$to) {
            throw new InvalidArgumentException('Isi "dari" dan "sampai" dengan tanggal berformat YYYY-MM-DD.');
        }
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }
        if ($from->diffInDays($to) > self::MAX_DAYS) {
            throw new InvalidArgumentException('Rentang tanggal maksimal ' . self::MAX_DAYS . ' hari. Minta pengguna mempersempit rentangnya.');
        }
        return [$from, $to];
    }

    private function day(mixed $v): ?Carbon
    {
        if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        try {
            $d = Carbon::createFromFormat('Y-m-d', $v)->startOfDay();
            return $d->format('Y-m-d') === $v ? $d : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function rangeText(Carbon $from, Carbon $to): string
    {
        return $from->isSameDay($to) ? $from->format('d/m/Y') : $from->format('d/m/Y') . ' sampai ' . $to->format('d/m/Y');
    }

    private function rp(float|int $v): string
    {
        return ($v < 0 ? '-' : '') . 'Rp' . number_format(abs((float) $v), 0, ',', '.');
    }

    private function qty(float $v): string
    {
        return rtrim(rtrim(number_format($v, 3, ',', '.'), '0'), ',');
    }
}
