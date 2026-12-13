<?php

use App\Http\Controllers\Perencanaan\PerencanaanController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Perencanaan Routes
|--------------------------------------------------------------------------
|
| Route export didaftarkan lebih dulu daripada route lain agar tidak
| tertangkap sebagai parameter (konvensi modul Dispenda).
|
*/

Route::middleware('auth')->prefix('Perencanaan')->name('perencanaan.')->group(function () {
    Route::get('/export', [PerencanaanController::class, 'export'])
        ->name('export');

    Route::get('/evaluasi-pembangunan', [PerencanaanController::class, 'evaluasiPembangunan'])
        ->name('evaluasi-pembangunan');

    Route::get('/program-kegiatan', [PerencanaanController::class, 'programKegiatan'])
        ->name('program-kegiatan');

    Route::get('/target-realisasi', [PerencanaanController::class, 'targetRealisasi'])
        ->name('target-realisasi');
});
