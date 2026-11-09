<?php

use App\Http\Controllers\DashboardController;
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

    Route::resource('outlet', OutletController::class)->except(['show', 'destroy'])
        ->names('outlets')->parameters(['outlet' => 'outlet'])->middleware('can:outlets.manage');
    Route::resource('pengguna', UserController::class)->except(['show', 'destroy'])
        ->names('users')->parameters(['pengguna' => 'user'])->middleware('can:users.manage');
    Route::resource('peran', RoleController::class)->except(['show', 'destroy'])
        ->names('roles')->parameters(['peran' => 'role'])->middleware('can:roles.manage');
});

require __DIR__.'/auth.php';
