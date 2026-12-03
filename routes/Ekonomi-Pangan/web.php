<?php

use App\Http\Controllers\EkonomiPangan\EkonomiPanganController;
use Illuminate\Support\Facades\Route;

Route::prefix('Ekonomi-Pangan')->name('ekonomi-pangan.')->group(function () {
    Route::get('/pertanian', [EkonomiPanganController::class, 'pertanian'])->name('pertanian');
    Route::get('/peternakan', [EkonomiPanganController::class, 'peternakan'])->name('peternakan');
    Route::get('/pangan', [EkonomiPanganController::class, 'pangan'])->name('pangan');
    Route::get('/perikanan', [EkonomiPanganController::class, 'perikanan'])->name('perikanan');
});
