<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KitchenController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\OutletController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dasbor');

Route::middleware('auth')->group(function () {
    Route::get('/dasbor', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profil', [ProfileController::class, 'update'])->name('profile.update');

    Route::middleware('can:settings.manage')->group(function () {
        Route::get('/panduan-awal', [SetupController::class, 'show'])->name('setup.show');
        Route::post('/panduan-awal', [SetupController::class, 'store'])->name('setup.store');
        Route::post('/panduan-awal/lewati', [SetupController::class, 'skip'])->name('setup.skip');
        Route::get('/pengaturan', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('can:pos.sell')->group(function () {
        Route::get('/kasir', [PosController::class, 'show'])->name('pos.show');
        Route::get('/kasir/katalog', [PosController::class, 'catalog'])->name('pos.catalog');
        Route::post('/kasir/bayar', [PosController::class, 'checkout'])->name('pos.checkout');
        Route::post('/kasir/shift', [PosController::class, 'openShift'])->name('pos.shift.open');
        Route::get('/kasir/bills', [PosController::class, 'bills'])->name('pos.bills');
        Route::post('/kasir/bill', [PosController::class, 'saveBill'])->name('pos.bill.save');
        Route::get('/kasir/bill/{sale}', [PosController::class, 'bill'])->name('pos.bill');
        Route::delete('/kasir/bill/{sale}', [PosController::class, 'deleteBill'])->name('pos.bill.delete');
        Route::get('/struk/{sale}', [ReceiptController::class, 'show'])->name('receipt.show');
        Route::get('/struk/{sale}/escpos', [ReceiptController::class, 'escpos'])->name('receipt.escpos');
        Route::get('/struk/{sale}/whatsapp', [ReceiptController::class, 'whatsapp'])->name('receipt.whatsapp');
    });

    Route::middleware('can:kitchen.view')->group(function () {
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
    Route::post('/penjualan/{sale}/batal', [SaleController::class, 'void'])->name('sales.void')->middleware('can:pos.void');

    Route::middleware('can:products.manage')->group(function () {
        Route::get('/kategori', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/kategori/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::get('/satuan', [UnitController::class, 'index'])->name('units.index');
        Route::post('/satuan', [UnitController::class, 'store'])->name('units.store');
        Route::put('/satuan/{unit}', [UnitController::class, 'update'])->name('units.update');
        Route::resource('produk', ProductController::class)->except(['show', 'destroy'])
            ->names('products')->parameters(['produk' => 'product']);
    });

    Route::middleware('can:stock.view')->group(function () {
        Route::get('/stok', [StockController::class, 'index'])->name('stock.index');
        Route::get('/stok/kartu/{product}', [StockController::class, 'card'])->name('stock.card');
    });
    Route::post('/stok/atur', [StockController::class, 'adjust'])->name('stock.adjust')->middleware('can:stock.count');

    Route::resource('outlet', OutletController::class)->except(['show', 'destroy'])
        ->names('outlets')->parameters(['outlet' => 'outlet'])->middleware('can:outlets.manage');
    Route::resource('pengguna', UserController::class)->except(['show', 'destroy'])
        ->names('users')->parameters(['pengguna' => 'user'])->middleware('can:users.manage');
    Route::resource('peran', RoleController::class)->except(['show', 'destroy'])
        ->names('roles')->parameters(['peran' => 'role'])->middleware('can:roles.manage');
});

require __DIR__.'/auth.php';
