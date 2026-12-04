<?php

use App\Http\Controllers\SdaLingkungan\SdaLingkunganController;
use Illuminate\Support\Facades\Route;

Route::prefix('Sda-Lingkungan')->name('sda-lingkungan.')->group(function () {
    Route::get('/kualitas-air-udara', [SdaLingkunganController::class, 'kualitasAirUdara'])
        ->name('kualitas-air-udara');

    Route::get('/timbulan-sampah', [SdaLingkunganController::class, 'timbulanSampah'])
        ->name('timbulan-sampah');

    Route::get('/izin-perusahaan', [SdaLingkunganController::class, 'izinPerusahaan'])
        ->name('izin-perusahaan');

    Route::get('/tutupan-lahan-rth', [SdaLingkunganController::class, 'tutupanLahanRth'])
        ->name('tutupan-lahan-rth');
});
