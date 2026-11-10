<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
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
