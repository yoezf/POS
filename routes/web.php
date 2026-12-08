<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\DeviceTestController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\InsightController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\QrisController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\ProductLabelController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockCountController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\TransferController;
use App\Http\Controllers\WasteController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/media-umkm/{folder}/{filename}', \App\Http\Controllers\TenantMediaController::class)
    ->where(['folder' => 'logos|products', 'filename' => '[A-Za-z0-9_-]+\.(jpg|jpeg|png|webp)']);

Route::middleware('auth')->group(function () {
    Route::get('/dasbor', DashboardController::class)->name('dashboard');

    Route::get('/tes-perangkat', [DeviceTestController::class, 'show'])->name('device.test');
    Route::get('/tes-perangkat/struk', [DeviceTestController::class, 'receipt'])->name('device.receipt');
    Route::get('/tes-perangkat/escpos', [DeviceTestController::class, 'escpos'])->name('device.escpos');
    Route::get('/panduan', HelpController::class)->name('help');
    Route::get('/paket', [PlanController::class, 'show'])->name('plan.show');
    Route::post('/paket/lisensi', [PlanController::class, 'license'])->name('plan.license')->middleware('can:settings.manage');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/panduan-awal', [SetupController::class, 'show'])->name('setup.show');
        Route::post('/panduan-awal', [SetupController::class, 'store'])->name('setup.store');
        Route::post('/panduan-awal/lewati', [SetupController::class, 'skip'])->name('setup.skip');
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/pengaturan/tes-whatsapp', [SettingController::class, 'testWhatsApp'])->name('settings.wa-test');
        Route::post('/pengaturan/tes-qris', [SettingController::class, 'testQris'])->name('settings.qris-test');
        Route::get('/cadangan', [BackupController::class, 'index'])->name('backups.index');
        Route::post('/cadangan', [BackupController::class, 'store'])->name('backups.store');
        Route::get('/cadangan/{name}', [BackupController::class, 'download'])->name('backups.download');
    });

    Route::middleware(['can:ai.ask', 'plan:ai'])->group(function () {
        Route::get('/tanya-ai', [AiController::class, 'index'])->name('ai.index');
        Route::post('/tanya-ai', [AiController::class, 'ask'])->name('ai.ask');
        Route::get('/tanya-ai/berkas/{file}', [AiController::class, 'file'])->name('ai.file');
        Route::post('/tanya-ai/baru', [AiController::class, 'reset'])->name('ai.reset');
    });

    Route::middleware(['can:expenses.manage', 'plan:expenses'])->group(function () {
        Route::get('/pengeluaran', [ExpenseController::class, 'index'])->name('expenses.index');
        Route::post('/pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');
        Route::delete('/pengeluaran/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/pengeluaran/kategori', [ExpenseController::class, 'storeCategory'])->name('expenses.categories.store');
    });

    Route::middleware(['can:promos.manage', 'plan:promos'])->group(function () {
        Route::get('/promo', [PromoController::class, 'index'])->name('promos.index');
        Route::get('/promo/baru', [PromoController::class, 'create'])->name('promos.create');
        Route::post('/promo', [PromoController::class, 'store'])->name('promos.store');
        Route::get('/promo/{promo}', [PromoController::class, 'edit'])->name('promos.edit');
        Route::put('/promo/{promo}', [PromoController::class, 'update'])->name('promos.update');
    });

    Route::middleware('can:pos.sell')->group(function () {
        Route::get('/kasir', [PosController::class, 'show'])->name('pos.show');
        Route::get('/kasir/katalog', [PosController::class, 'catalog'])->name('pos.catalog');
        Route::post('/kasir/qris', [QrisController::class, 'create'])->name('qris.create');
        Route::get('/kasir/qris/{payment}', [QrisController::class, 'status'])->name('qris.status');
        Route::get('/kasir/qris/{payment}/qr', [QrisController::class, 'image'])->name('qris.image');
        Route::post('/kasir/qris/{payment}/simulate', [QrisController::class, 'simulate'])->name('qris.simulate');
        Route::post('/kasir/bayar', [PosController::class, 'checkout'])->name('pos.checkout');
        Route::post('/kasir/shift', [PosController::class, 'openShift'])->name('pos.shift.open');
        Route::middleware('plan:open_bill')->group(function () {
            Route::get('/kasir/bills', [PosController::class, 'bills'])->name('pos.bills');
            Route::post('/kasir/bill', [PosController::class, 'saveBill'])->name('pos.bill.save');
            Route::get('/kasir/bill/{sale}', [PosController::class, 'bill'])->name('pos.bill');
            Route::delete('/kasir/bill/{sale}', [PosController::class, 'deleteBill'])->name('pos.bill.delete');
        });
        Route::get('/struk/{sale}', [ReceiptController::class, 'show'])->name('receipt.show');
        Route::get('/struk/{sale}/escpos', [ReceiptController::class, 'escpos'])->name('receipt.escpos');
        Route::get('/struk/{sale}/whatsapp', [ReceiptController::class, 'whatsapp'])->name('receipt.whatsapp');
    });

    Route::middleware(['can:kitchen.view', 'plan:kitchen'])->group(function () {
        Route::get('/dapur', [KitchenController::class, 'show'])->name('kitchen.show');
        Route::get('/dapur/data', [KitchenController::class, 'data'])->name('kitchen.data');
        Route::post('/dapur/{ticket}/siap', [KitchenController::class, 'ready'])->name('kitchen.ready');
        Route::get('/dapur/{ticket}/tiket', [KitchenController::class, 'print'])->name('kitchen.print');
        Route::get('/dapur/{ticket}/escpos', [KitchenController::class, 'escpos'])->name('kitchen.escpos');
    });

    Route::middleware('can:shift.manage')->group(function () {
        Route::get('/shift', [ShiftController::class, 'show'])->name('shift.show');
        Route::post('/shift/{shift}/tutup', [ShiftController::class, 'close'])->name('shift.close');
    });

    Route::middleware('can:sales.view')->group(function () {
        Route::get('/penjualan', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/penjualan/{sale}', [SaleController::class, 'show'])->name('sales.show');
    });
    Route::post('/penjualan/{sale}/retur', [SaleController::class, 'refund'])->name('sales.refund')->middleware('can:sales.view');
    Route::post('/penjualan/{sale}/batal', [SaleController::class, 'void'])->name('sales.void')->middleware('can:sales.view');

    Route::middleware('can:reports.sales')->group(function () {
        Route::get('/laporan/penjualan', [ReportController::class, 'sales'])->name('reports.sales');
        Route::get('/laporan/terlaris', [ReportController::class, 'items'])->name('reports.items')->middleware('plan:reports');
    });
    Route::middleware('plan:alerts')->group(function () {
        Route::get('/laporan/ringkasan', [InsightController::class, 'summary'])->name('insights.summary')->middleware('can:reports.sales');
        Route::post('/laporan/ringkasan/kirim', [InsightController::class, 'sendSummary'])->name('insights.summary.send')->middleware('can:reports.sales');
        Route::get('/laporan/pengawasan', [InsightController::class, 'cashiers'])->name('insights.cashiers')->middleware('can:reports.finance');
    });
    Route::get('/belanja', [InsightController::class, 'shopping'])->name('insights.shopping')->middleware(['can:purchases.manage', 'plan:purchases']);
    Route::get('/laporan/laba-rugi', [ReportController::class, 'profit'])->name('reports.profit')->middleware(['can:reports.finance', 'plan:reports']);

    Route::middleware('can:products.manage')->group(function () {
        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::get('/satuan', [UnitController::class, 'index'])->name('units.index');
        Route::post('/satuan', [UnitController::class, 'store'])->name('units.store');
        Route::put('/satuan/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::get('/produk/barcode-baru', [ProductController::class, 'newBarcode'])->name('products.barcode');
        Route::get('/produk/label', [ProductLabelController::class, 'index'])->name('products.labels');
        Route::post('/produk/label/buat', [ProductLabelController::class, 'make'])->name('products.labels.make');
        Route::post('/produk/label/cetak', [ProductLabelController::class, 'print'])->name('products.labels.print');
        Route::get('/produk/impor', [ProductImportController::class, 'show'])->name('products.import');
        Route::get('/produk/impor/contoh', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::post('/produk/impor', [ProductImportController::class, 'store'])->name('products.import.store');
        Route::resource('produk', ProductController::class)->except(['show', 'destroy'])
            ->names('products')->parameters(['produk' => 'product']);
    });

    Route::middleware('can:stock.view')->group(function () {
        Route::get('/stok', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stok/kartu/{product}', [StockController::class, 'card'])->name('stock.card');
    });
    Route::post('/stok/atur', [StockController::class, 'adjust'])->name('stock.adjust')->middleware('can:stock.count');

    Route::middleware(['can:purchases.manage', 'plan:purchases'])->group(function () {
        Route::get('/supplier', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::post('/supplier', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::put('/supplier/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
        Route::get('/pembelian', [PurchaseController::class, 'index'])->name('purchases.index');
        Route::get('/pembelian/baru', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::post('/pembelian', [PurchaseController::class, 'store'])->name('purchases.store');
        Route::get('/pembelian/{purchase}', [PurchaseController::class, 'show'])->name('purchases.show');
        Route::post('/pembelian/{purchase}/batal', [PurchaseController::class, 'void'])->name('purchases.void');
    });

    Route::middleware(['can:stock.transfer', 'plan:transfer'])->group(function () {
        Route::get('/transfer', [TransferController::class, 'index'])->name('transfers.index');
        Route::get('/transfer/baru', [TransferController::class, 'create'])->name('transfers.create');
        Route::post('/transfer', [TransferController::class, 'store'])->name('transfers.store');
        Route::get('/transfer/{transfer}', [TransferController::class, 'show'])->name('transfers.show');
        Route::post('/transfer/{transfer}/terima', [TransferController::class, 'receive'])->name('transfers.receive');
        Route::post('/transfer/{transfer}/batal', [TransferController::class, 'cancel'])->name('transfers.cancel');
    });

    Route::middleware(['can:stock.count', 'plan:stock_ops'])->group(function () {
        Route::get('/hitung-stok', [StockCountController::class, 'index'])->name('counts.index');
        Route::get('/hitung-stok/baru', [StockCountController::class, 'create'])->name('counts.create');
        Route::post('/hitung-stok', [StockCountController::class, 'store'])->name('counts.store');
        Route::get('/hitung-stok/{count}', [StockCountController::class, 'show'])->name('counts.show');
        Route::get('/barang-keluar', [WasteController::class, 'index'])->name('wastes.index');
        Route::post('/barang-keluar', [WasteController::class, 'store'])->name('wastes.store');
    });

    Route::resource('outlet', OutletController::class)->except(['show', 'destroy'])
        ->names('outlets')->parameters(['outlet' => 'outlet'])->middleware('can:outlets.manage');
    Route::resource('pengguna', UserController::class)->except(['show', 'destroy'])
        ->names('users')->parameters(['pengguna' => 'user'])->middleware('can:users.manage');
    Route::resource('peran', RoleController::class)->except(['show', 'destroy'])
        ->names('roles')->parameters(['peran' => 'role'])->middleware(['can:roles.manage', 'plan:roles']);
});

require __DIR__.'/auth.php';
