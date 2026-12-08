<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\Unit;
use App\Models\User;
use App\Services\SaleService;
use App\Services\StockOpsService;
use App\Support\Charges;
use Database\Seeders\RolesSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fills the database with a sample restaurant for demos: menu with recipes, two outlets (one adds
 * PB1 + service, one has tax inside its prices), staff, and weeks of sales, purchases, shifts, waste
 * and counts. Running it again resets everything to the same starting point.
 *
 * It wipes the database, so it only runs on an empty one or on one it filled itself (setting demo=1).
 */
class PosDemo extends Command
{
    protected $signature = 'pos:demo
        {--days=30 : Days of sales history}
        {--password=demo1234 : Password of every demo account}
        {--jam= : Pretend it is this time (HH:MM) for today, e.g. 15:30, when building in the morning or at night}
        {--reset : Put the demo back as it was right after it was built (seconds, MySQL)}';

    protected $description = 'Isi atau reset database dengan data resto contoh untuk demo (menghapus semua data)';

    private array $u = [];      // unit id by name
    private array $p = [];      // product by name
    private User $owner;

    public function handle(SaleService $sales, StockOpsService $ops): int
    {
        if (config('tenancy.enabled')) {
            $this->error('Data demo instalasi tunggal tidak tersedia dalam mode multi-tenant.');

            return self::FAILURE;
        }

        $isDemo = Schema::hasTable('settings') && DB::table('settings')->where(['key' => 'demo', 'value' => '1'])->exists();
        $isEmpty = !Schema::hasTable('users') || !DB::table('users')->exists();
        if (!$isDemo && !$isEmpty) {
            $this->error('Database "' . DB::getDatabaseName() . '" berisi data usaha sungguhan. Demo hanya dipasang di database kosong atau database demo.');
            $this->line('Buat database baru untuk demo, isi DB_DATABASE-nya, lalu jalankan perintah ini lagi.');
            return self::FAILURE;
        }
        if ($this->option('reset')) {
            return $this->restore();
        }
        $days = max(1, min(90, (int) $this->option('days')));
        $password = (string) $this->option('password');
        if (strlen($password) < 8) {
            $this->error('Kata sandi minimal 8 karakter.');
            return self::FAILURE;
        }

        $started = microtime(true);
        $base = today(); // taken before the clock is moved around for the history
        mt_srand(2026); // same data on every reset
        $this->info('1/4 Mengosongkan database...');
        Artisan::call('migrate:fresh', ['--force' => true]);
        (new RolesSeeder())->run();

        $this->info('2/4 Usaha, outlet, karyawan, menu dan resep...');
        [$pusat, $kios, $staff] = $this->business($password);
        Setting::put(['demo_password' => $password]); // shown on the login page of this demo database only
        $this->catalog();
        $suppliers = collect(['Toko Beras Makmur', 'Pasar Induk Caringin', 'Distributor Kopi Priangan'])
            ->map(fn ($n) => Supplier::create(['name' => $n, 'phone' => '08' . mt_rand(1100000000, 1399999999)]));

        $this->info("3/4 Riwayat {$days} hari (penjualan, belanja, shift, barang keluar, hitung stok)...");
        $bar = $this->output->createProgressBar($days);
        for ($d = $days; $d >= 1; $d--) {
            $day = $base->copy()->subDays($d);
            DB::transaction(function () use ($day, $d, $days, $sales, $ops, $pusat, $kios, $staff, $suppliers) {
                if (($days - $d) % 7 === 0) {
                    $this->restock($ops, $staff['gudang'], $pusat, $suppliers, $day, false, $d <= 7);
                    $this->restock($ops, $staff['budi'], $kios, $suppliers, $day, true, $d <= 7);
                }
                $weekend = $day->isWeekend() ? 1.35 : 1.0;
                $this->trade($sales, $staff['sari'], $pusat, $day->copy()->setTime(10, 0), $day->copy()->setTime(21, 30), (int) round(mt_rand(26, 38) * $weekend), true);
                $this->trade($sales, $staff['budi'], $kios, $day->copy()->setTime(7, 0), $day->copy()->setTime(16, 0), (int) round(mt_rand(12, 20) * $weekend), false);
                $this->extras($ops, $staff, $pusat, $kios, $day, $d, $days);
            });
            $bar->advance();
        }
        $bar->finish();
        $this->newLine();

        $this->info('4/4 Hari ini: shift kasir terbuka dan pesanan di dapur...');
        Carbon::setTestNow();
        $this->today($sales, $staff['sari'], $pusat);
        Carbon::setTestNow();
        // Paid orders were served long ago; only the open bills still wait on the kitchen screen.
        DB::table('kitchen_tickets')->whereNull('ready_at')->whereIn('sale_id', Sale::where('status', '!=', 'open')->select('id'))
            ->update(['ready_at' => DB::raw('created_at')]);

        Setting::put(['demo_built_on' => today()->toDateString()]);
        $this->snapshot();

        $this->newLine();
        $this->info(sprintf('Selesai dalam %d detik. Jalankan demo-server.cmd lalu buka http://127.0.0.1:8041', microtime(true) - $started));
        $this->table(['Akun', 'Peran', 'Outlet'], [
            ['pemilik', 'Pemilik', 'semua'], ['sari', 'Kasir (shift sudah dibuka)', 'Resto Pusat'], ['budi', 'Kasir', 'Kios Stasiun'],
            ['dapur', 'Dapur', 'Resto Pusat'], ['gudang', 'Gudang', 'Resto Pusat'],
        ]);
        $this->line('Kata sandi semua akun: ' . $password);
        $this->line('Kembalikan ke awal di antara sesi demo (beberapa detik): php artisan pos:demo --reset');
        $this->line('Bangun ulang dengan tanggal hari ini (mis. pagi sebelum acara): php artisan pos:demo');
        return self::SUCCESS;
    }

    private function snapshotName(): string
    {
        return DB::getDatabaseName() . '_snapshot';
    }

    /** @return string[] */
    private function tables(string $database): array
    {
        return array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW TABLES FROM `' . $database . '`'));
    }

    /** A copy of the freshly built demo next to it, so --reset can bring it back in seconds. */
    private function snapshot(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->warn('Salinan untuk --reset hanya dibuat di MySQL. Jalankan pos:demo lagi untuk reset.');
            return;
        }
        $db = DB::getDatabaseName();
        $snap = $this->snapshotName();
        DB::statement("DROP DATABASE IF EXISTS `$snap`");
        DB::statement("CREATE DATABASE `$snap`");
        foreach ($this->tables($db) as $t) {
            DB::statement("CREATE TABLE `$snap`.`$t` LIKE `$db`.`$t`");
            DB::statement("INSERT INTO `$snap`.`$t` SELECT * FROM `$db`.`$t`");
        }
    }

    private function restore(): int
    {
        $db = DB::getDatabaseName();
        $snap = $this->snapshotName();
        if (DB::getDriverName() !== 'mysql' || !DB::select('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?', [$snap])) {
            $this->error('Belum ada salinan demo. Jalankan dulu: php artisan pos:demo');
            return self::FAILURE;
        }
        $started = microtime(true);
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($this->tables($db) as $t) {
                DB::statement("DROP TABLE `$db`.`$t`");
            }
            foreach ($this->tables($snap) as $t) {
                DB::statement("CREATE TABLE `$db`.`$t` LIKE `$snap`.`$t`");
                DB::statement("INSERT INTO `$db`.`$t` SELECT * FROM `$snap`.`$t`");
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
        Artisan::call('migrate', ['--force' => true]); // the snapshot may predate a newer migration
        Cache::flush();
        $this->info(sprintf('Demo kembali ke awal dalam %.1f detik.', microtime(true) - $started));
        $built = Setting::get('demo_built_on');
        if ($built && $built !== today()->toDateString()) {
            $this->warn("Data demo dibangun tanggal $built, jadi angka \"hari ini\" di dasbor kosong. Bangun ulang dengan: php artisan pos:demo");
        }
        return self::SUCCESS;
    }

    private function business(string $password): array
    {
        Setting::put([
            'demo' => '1',
            'business_name' => 'Dapur Nusantara',
            'payment_methods' => ['cash', 'qris', 'transfer', 'gofood', 'grabfood'],
            'receipt_paper' => '58',
            'receipt_footer' => 'Terima kasih! Ikuti kami di IG @dapurnusantara',
            'setup_completed_at' => now()->toDateTimeString(),
            'margin_min' => '50', // so the demo flags the chicken dishes, whose cost rose in the last week
        ]);
        $pusat = Outlet::create(['name' => 'Resto Pusat', 'address' => 'Jl. Merdeka No. 12, Bandung', 'phone' => '0812-2000-1234',
            'tax_name' => 'PB1', 'tax_rate' => 10, 'service_rate' => 5, 'prices_include_tax' => false]);
        $kios = Outlet::create(['name' => 'Kios Stasiun', 'address' => 'Area Stasiun Bandung', 'phone' => '0812-2000-5678',
            'tax_name' => 'PB1', 'tax_rate' => 10, 'service_rate' => 0, 'prices_include_tax' => true]);

        $make = function (string $username, string $name, string $role, ?Outlet $outlet) use ($password) {
            $u = User::create(['name' => $name, 'username' => $username, 'password' => $password, 'is_active' => true, 'outlet_id' => $outlet?->id]);
            $u->assignRole($role);
            return $u;
        };
        $this->owner = $make('pemilik', 'Pemilik', 'Pemilik', null);
        // Supervisor PIN of the demo owner (shown in the demo script): cashier discounts above the limit and voids ask for it.
        $this->owner->forceFill(['pin_hash' => \Illuminate\Support\Facades\Hash::make('1234')])->save();
        \App\Models\Promo::create(['name' => 'Happy Hour 20%', 'type' => 'percent', 'value' => 20, 'max_discount' => 20000, 'time_from' => '14:00', 'time_to' => '17:00']);
        \App\Models\Promo::create(['name' => 'Voucher Rp5.000', 'type' => 'amount', 'value' => 5000, 'min_spend' => 30000, 'code' => 'HEMAT5']);
        \App\Models\Promo::create(['name' => 'Member 10%', 'type' => 'percent', 'value' => 10]);
        // Running costs of this month so the demo's laba rugi shows a net profit.
        foreach ([['Sewa', 3500000, 1, 'Sewa ruko bulan ini'], ['Gaji', 4200000, 1, 'Gaji 3 karyawan'], ['Listrik dan air', 850000, 3, 'Token listrik dan PDAM'], ['Gas dan BBM', 320000, 5, '2 tabung gas']] as [$cat, $amount, $day, $note]) {
            \App\Models\Expense::create(['outlet_id' => $pusat->id, 'category_id' => \App\Models\ExpenseCategory::where('name', $cat)->value('id'), 'user_id' => $this->owner->id,
                'spent_on' => min(today(), today()->startOfMonth()->addDays($day - 1))->toDateString(), 'amount' => $amount, 'note' => $note]);
        }
        return [$pusat, $kios, [
            'sari' => $make('sari', 'Sari', 'Kasir', $pusat),
            'budi' => $make('budi', 'Budi', 'Kasir', $kios),
            'dapur' => $make('dapur', 'Tim Dapur', 'Dapur', $pusat),
            'gudang' => $make('gudang', 'Andi Gudang', 'Gudang', $pusat),
        ]];
    }

    private function catalog(): void
    {
        $this->u = Unit::pluck('id', 'name')->all();
        $cat = [];
        foreach (['Makanan', 'Minuman', 'Camilan'] as $i => $n) {
            $cat[$n] = Category::create(['name' => $n, 'sort' => $i]);
        }
        // [name, unit, cost per unit, minimum stock]
        foreach ([
            ['Beras', 'Kg', 14000, 10], ['Ayam fillet', 'Kg', 55000, 5], ['Telur', 'Kg', 30000, 3], ['Mie telur', 'Kg', 28000, 3],
            ['Minyak goreng', 'Liter', 18000, 5], ['Bumbu racik', 'Kg', 60000, 1], ['Sambal', 'Kg', 40000, 1], ['Teh celup', 'Pcs', 300, 100],
            ['Gula pasir', 'Kg', 16000, 3], ['Kopi bubuk', 'Kg', 180000, 1], ['Susu UHT', 'Liter', 20000, 6], ['Kentang beku', 'Kg', 38000, 4],
            ['Keju', 'Kg', 120000, 1], ['Cup plastik', 'Pcs', 600, 150], ['Es batu', 'Kg', 3000, 20],
        ] as [$n, $unit, $cost, $min]) {
            $this->p[$n] = Product::create(['name' => $n, 'type' => 'bahan', 'unit_id' => $this->u[$unit], 'cost' => $cost, 'min_stock' => $min]);
        }
        $this->p['Air Mineral'] = Product::create(['name' => 'Air Mineral', 'type' => 'menu', 'category_id' => $cat['Minuman']->id,
            'unit_id' => $this->u['Pcs'], 'price' => 5000, 'cost' => 2500, 'to_kitchen' => false, 'min_stock' => 24, 'sku' => 'AM600']);

        // [name, category, price, recipe [bahan, qty, unit]]
        $menus = [
            ['Nasi Goreng Spesial', 'Makanan', 25000, [['Beras', 150, 'Gram'], ['Telur', 60, 'Gram'], ['Ayam fillet', 50, 'Gram'], ['Bumbu racik', 15, 'Gram'], ['Minyak goreng', 20, 'ML']]],
            ['Mie Goreng Jawa', 'Makanan', 23000, [['Mie telur', 120, 'Gram'], ['Telur', 60, 'Gram'], ['Bumbu racik', 15, 'Gram'], ['Minyak goreng', 20, 'ML']]],
            ['Ayam Geprek', 'Makanan', 22000, [['Ayam fillet', 150, 'Gram'], ['Beras', 150, 'Gram'], ['Sambal', 30, 'Gram'], ['Minyak goreng', 50, 'ML']]],
            ['Nasi Ayam Bakar', 'Makanan', 28000, [['Ayam fillet', 180, 'Gram'], ['Beras', 150, 'Gram'], ['Bumbu racik', 20, 'Gram']]],
            ['Kentang Goreng', 'Camilan', 15000, [['Kentang beku', 150, 'Gram'], ['Minyak goreng', 30, 'ML']]],
            ['Es Teh Manis', 'Minuman', 6000, [['Teh celup', 1, 'Pcs'], ['Gula pasir', 20, 'Gram'], ['Es batu', 150, 'Gram'], ['Cup plastik', 1, 'Pcs']]],
            ['Es Kopi Susu', 'Minuman', 18000, [['Kopi bubuk', 18, 'Gram'], ['Susu UHT', 120, 'ML'], ['Gula pasir', 15, 'Gram'], ['Es batu', 150, 'Gram'], ['Cup plastik', 1, 'Pcs']]],
            ['Teh Tarik', 'Minuman', 12000, [['Teh celup', 2, 'Pcs'], ['Susu UHT', 100, 'ML'], ['Gula pasir', 20, 'Gram'], ['Cup plastik', 1, 'Pcs']]],
        ];
        $toppings = [
            ['+ Telur Ceplok', 5000, [['Telur', 60, 'Gram'], ['Minyak goreng', 10, 'ML']]],
            ['+ Keju', 5000, [['Keju', 20, 'Gram']]],
            ['+ Extra Shot', 7000, [['Kopi bubuk', 18, 'Gram']]],
        ];
        $recipe = function (Product $p, array $lines) {
            foreach ($lines as [$b, $qty, $unit]) {
                RecipeItem::create(['product_id' => $p->id, 'ingredient_id' => $this->p[$b]->id, 'qty' => $qty, 'unit_id' => $this->u[$unit]]);
            }
        };
        foreach ($toppings as [$n, $price, $lines]) {
            $this->p[$n] = Product::create(['name' => $n, 'type' => 'topping', 'unit_id' => $this->u['Porsi'], 'price' => $price, 'track_stock' => false]);
            $recipe($this->p[$n], $lines);
        }
        foreach ($menus as [$n, $c, $price, $lines]) {
            $this->p[$n] = Product::create(['name' => $n, 'type' => 'menu', 'category_id' => $cat[$c]->id, 'unit_id' => $this->u['Porsi'], 'price' => $price, 'track_stock' => false]);
            $recipe($this->p[$n], $lines);
        }
        foreach (['Nasi Goreng Spesial', 'Mie Goreng Jawa', 'Ayam Geprek'] as $n) {
            $this->p[$n]->toppings()->attach([$this->p['+ Telur Ceplok']->id, $this->p['+ Keju']->id]);
        }
        $this->p['Kentang Goreng']->toppings()->attach($this->p['+ Keju']->id);
        $this->p['Es Kopi Susu']->toppings()->attach($this->p['+ Extra Shot']->id);
    }

    /**
     * A week of supplies, about 10% above what each outlet uses in a week. In the last week chicken
     * costs more, so the margin report has a story to tell.
     */
    private function restock(StockOpsService $ops, User $by, Outlet $outlet, $suppliers, Carbon $day, bool $kiosk, bool $lastWeek): void
    {
        Carbon::setTestNow($day->copy()->setTime(8, 0));
        $ayam = $lastWeek ? 64000 : 55000;
        // [bahan, qty resto, qty kiosk, unit, price]
        $buy = [
            0 => [['Beras', 48, 4, 'Kg', 14000], ['Minyak goreng', 12, 2, 'Liter', 18000], ['Gula pasir', 5.5, 3.5, 'Kg', 16000], ['Air Mineral', 40, 40, 'Pcs', 2500], ['Cup plastik', 300, 180, 'Pcs', 600]],
            1 => [['Ayam fillet', 38, 4, 'Kg', $ayam], ['Telur', 16, 1, 'Kg', 30000], ['Mie telur', 10, 0, 'Kg', 28000], ['Bumbu racik', 5, 0, 'Kg', 60000],
                ['Sambal', 3.5, 1, 'Kg', 40000], ['Kentang beku', 8, 4.5, 'Kg', 38000], ['Keju', 1.5, 0.5, 'Kg', 120000], ['Es batu', 36, 22, 'Kg', 3000], ['Teh celup', 250, 130, 'Pcs', 300]],
            2 => [['Kopi bubuk', 2, 2, 'Kg', 180000], ['Susu UHT', 15, 13, 'Liter', 20000]],
        ];
        foreach ($buy as $i => $lines) {
            $lines = array_values(array_filter(array_map(fn ($l) => [
                'product_id' => $this->p[$l[0]]->id, 'qty' => $kiosk ? $l[2] : $l[1], 'unit_id' => $this->u[$l[3]],
                'price' => round($l[4] * mt_rand(97, 103) / 100 / 100) * 100,
            ], $lines), fn ($l) => $l['qty'] > 0));
            $ops->purchase($by, $outlet->id, $suppliers[$i]->id, $day->format('Y-m-d'), null, $lines);
        }
    }

    /** One shift of sales between $open and $close, then the cashier counts the drawer. */
    private function trade(SaleService $sales, User $cashier, Outlet $outlet, Carbon $open, Carbon $close, int $count, bool $resto, ?Carbon $until = null): void
    {
        Carbon::setTestNow($open);
        $shift = $sales->openShift($cashier, $outlet->id, 300000);
        $span = ($until ?? $close)->diffInSeconds($open, true);
        $times = [];
        for ($i = 0; $i < $count; $i++) {
            $times[] = (int) ($span * (mt_rand(0, 1000) / 1000) ** 1.1); // a little busier early on
        }
        sort($times);
        foreach ($times as $t) {
            Carbon::setTestNow($open->copy()->addSeconds($t));
            $sale = $this->sell($sales, $cashier, $outlet, $resto);
            if ($sale && mt_rand(1, 90) === 1) {
                $sales->void($sale, $this->owner, 'Salah input menu');
            }
        }
        if ($resto && !$until && mt_rand(1, 6) === 1) {
            // Now and then a table's bill is deleted after the kitchen cooked it: the cashier watch page shows it.
            Carbon::setTestNow($close->copy()->subHours(2));
            $bill = $sales->saveOpenBill($cashier, $outlet->id, ['label' => 'Meja ' . mt_rand(1, 12), 'items' => $this->cart(true)]);
            Carbon::setTestNow($close->copy()->subMinutes(100));
            $sales->deleteOpenBill($bill, $cashier);
        }
        if ($until) {
            return; // today: shift stays open
        }
        Carbon::setTestNow($close);
        $expected = $sales->shiftSummary($shift)['expected_cash'];
        $off = mt_rand(1, 10) <= 7 ? 0 : -500 * mt_rand(1, 30);
        $sales->closeShift($shift, $expected + $off, $off ? 'Uang kembalian kurang teliti' : null);
    }

    private function cart(bool $resto): array
    {
        $weights = $resto
            ? ['Nasi Goreng Spesial' => 22, 'Ayam Geprek' => 20, 'Mie Goreng Jawa' => 14, 'Nasi Ayam Bakar' => 12, 'Kentang Goreng' => 8, 'Es Teh Manis' => 26, 'Es Kopi Susu' => 14, 'Teh Tarik' => 8, 'Air Mineral' => 6]
            : ['Es Kopi Susu' => 30, 'Es Teh Manis' => 22, 'Teh Tarik' => 12, 'Kentang Goreng' => 10, 'Ayam Geprek' => 8, 'Air Mineral' => 14];
        $pick = function () use ($weights) {
            $r = mt_rand(1, array_sum($weights));
            foreach ($weights as $n => $w) {
                if (($r -= $w) <= 0) {
                    return $n;
                }
            }
        };
        $items = [];
        $lines = mt_rand(1, 10) <= 3 ? 1 : mt_rand(2, $resto ? 4 : 2);
        for ($i = 0; $i < $lines; $i++) {
            $p = $this->p[$pick()];
            $toppings = [];
            foreach ($p->toppings as $t) {
                if (mt_rand(1, 5) === 1) {
                    $toppings[] = ['product_id' => $t->id, 'qty' => 1];
                }
            }
            $items[] = ['product_id' => $p->id, 'qty' => mt_rand(1, 6) === 1 ? 2 : 1, 'toppings' => $toppings,
                'note' => mt_rand(1, 12) === 1 ? 'tidak pedas' : null];
        }
        return $items;
    }

    private function sell(SaleService $sales, User $cashier, Outlet $outlet, bool $resto): ?Sale
    {
        $items = $this->cart($resto);
        $takeaway = $resto && mt_rand(1, 10) <= 3;
        // The total first, to pay it the way people do: cash rounded up to a note, the rest exact.
        $subtotal = 0;
        foreach ($items as $i) {
            $unit = Product::find($i['product_id'])->price;
            foreach ($i['toppings'] as $t) {
                $unit += Product::find($t['product_id'])->price * $t['qty'];
            }
            $subtotal += $unit * $i['qty'];
        }
        $total = Charges::for($outlet, $subtotal, $takeaway)['total'];
        $r = mt_rand(1, 100);
        $method = $r <= 52 ? 'cash' : ($r <= 82 ? 'qris' : ($r <= 88 ? 'transfer' : ($resto ? ($r <= 95 ? 'gofood' : 'grabfood') : 'qris')));
        $step = [5000, 10000, 50000][mt_rand(0, 2)];
        $amount = $method === 'cash' ? ceil($total / $step) * $step : $total;
        return $sales->checkout($cashier, $outlet->id, [
            'items' => $items, 'takeaway' => $takeaway,
            'payments' => [['method' => $method, 'amount' => $amount]],
        ]);
    }

    private function extras(StockOpsService $ops, array $staff, Outlet $pusat, Outlet $kios, Carbon $day, int $d, int $days): void
    {
        Carbon::setTestNow($day->copy()->setTime(22, 15));
        if (mt_rand(1, 10) <= 3) {
            [$n, $qty, $unit, $why] = [['Es batu', 3, 'Kg', 'lain'], ['Kentang beku', 500, 'Gram', 'rusak'], ['Es Teh Manis', 1, 'Porsi', 'tumpah'], ['Susu UHT', 1, 'Liter', 'basi']][mt_rand(0, 3)];
            $ops->waste($staff['gudang'], $pusat->id, $this->p[$n]->id, $qty, $this->u[$unit], $why, null);
        }
        if ($d === intdiv($days, 2)) {
            Carbon::setTestNow($day->copy()->setTime(9, 0));
            $t = $ops->sendTransfer($staff['gudang'], $pusat->id, $kios->id, 'Stok tambahan akhir pekan', [
                ['product_id' => $this->p['Kopi bubuk']->id, 'qty' => 1], ['product_id' => $this->p['Susu UHT']->id, 'qty' => 12], ['product_id' => $this->p['Cup plastik']->id, 'qty' => 200],
            ]);
            Carbon::setTestNow($day->copy()->setTime(11, 0));
            $ops->receiveTransfer($t, $staff['budi'], $t->items->mapWithKeys(fn ($i) => [$i->id => $i->product_id === $this->p['Susu UHT']->id ? 11 : $i->qty])->all());
        }
        if ($d === 7 || $d === intdiv($days, 2) + 1) {
            Carbon::setTestNow($day->copy()->setTime(22, 30));
            $counted = [];
            foreach (['Beras', 'Ayam fillet', 'Gula pasir', 'Cup plastik', 'Air Mineral'] as $n) {
                $sys = (float) Stock::where(['outlet_id' => $pusat->id, 'product_id' => $this->p[$n]->id])->value('qty');
                if ($sys <= 0) {
                    continue;
                }
                $counted[$this->p[$n]->id] = max(0, round($sys * (mt_rand(960, 1000) / 1000), $n === 'Cup plastik' || $n === 'Air Mineral' ? 0 : 2));
            }
            $ops->postCount($staff['gudang'], $pusat->id, $counted, 'Hitung stok mingguan');
        }
    }

    /** Today: the cashier's shift is open with a few sales, two tables are eating (open bills in the kitchen). */
    private function today(SaleService $sales, User $cashier, Outlet $pusat): void
    {
        $at = (string) $this->option('jam');
        $now = preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $at, $m) ? today()->setTime((int) $m[1], (int) $m[2]) : now()->copy();
        // Open at 10:00 like every other day (earlier in the morning: an hour ago), about 3 sales per hour so far.
        $open = $now->hour >= 11 ? today()->setTime(10, 0) : $now->copy()->subHour();
        $until = $now->copy()->subMinutes(10);
        $hours = min(11.5, $open->diffInMinutes($until, true) / 60);
        $this->trade($sales, $cashier, $pusat, $open, $now, max(3, (int) round($hours * 3)), true, $until);
        foreach (['Meja 3' => -6, 'Meja 7' => -2] as $label => $min) {
            Carbon::setTestNow($now->copy()->addMinutes($min));
            $sales->saveOpenBill($cashier, $pusat->id, ['label' => $label, 'items' => $this->cart(true)]);
        }
    }
}
