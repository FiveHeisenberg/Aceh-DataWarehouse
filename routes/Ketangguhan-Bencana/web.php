<?php

use App\Http\Controllers\KetangguhanBencana\KetangguhanBencanaController;
use Illuminate\Support\Facades\Route;

Route::prefix('Ketangguhan-Bencana')->name('ketangguhan-bencana.')->group(function () {
    Route::get('/overview', [KetangguhanBencanaController::class, 'overview'])
        ->name('overview');

    Route::get('/detail-kejadian/{id?}', [KetangguhanBencanaController::class, 'detailKejadian'])
        ->name('detail-kejadian');

    Route::get('/daftar-kejadian', [KetangguhanBencanaController::class, 'daftarKejadian'])
        ->name('daftar-kejadian');

    Route::get('/kejadian-dampak', [KetangguhanBencanaController::class, 'kejadianDampak'])
        ->name('kejadian-dampak');

    Route::get('/distribusi-bantuan', [KetangguhanBencanaController::class, 'distribusiBantuan'])
        ->name('distribusi-bantuan');

    Route::get('/rehabilitasi', [KetangguhanBencanaController::class, 'rehabilitasi'])
        ->name('rehabilitasi');

    Route::get('/rekonstruksi', [KetangguhanBencanaController::class, 'rekonstruksi'])
        ->name('rekonstruksi');
});
