<?php

use App\Http\Controllers\PlatformController;
use App\Http\Middleware\RequirePlatform;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->attributes->get('platform_host') ? redirect()->route('platform.index') : redirect('/dasbor');
});

Route::prefix('pusat')->name('platform.')->middleware(RequirePlatform::class)->group(function () {
    Route::get('masuk', [PlatformController::class, 'login'])->name('login');
    Route::post('masuk', [PlatformController::class, 'authenticate'])->middleware('throttle:8,1')->name('authenticate');

    Route::middleware(RequirePlatform::class.':admin')->group(function () {
        Route::get('/', [PlatformController::class, 'index'])->name('index');
        Route::post('keluar', [PlatformController::class, 'logout'])->name('logout');
        Route::get('umkm/baru', [PlatformController::class, 'create'])->name('create');
        Route::post('umkm', [PlatformController::class, 'store'])->name('store');
        Route::get('umkm/{tenant}', [PlatformController::class, 'edit'])->name('edit');
        Route::patch('umkm/{tenant}', [PlatformController::class, 'update'])->name('update');
        Route::post('umkm/{tenant}/akses', [PlatformController::class, 'access'])->name('access');
        Route::post('umkm/{tenant}/siapkan', [PlatformController::class, 'retry'])->name('retry');
    });
});
