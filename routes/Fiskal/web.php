<?php

use App\Http\Controllers\Fiskal\FiskalController;
use Illuminate\Support\Facades\Route;

Route::prefix('Fiskal')->name('fiskal.')->group(function () {
    Route::get('/ringkasan-apba', [FiskalController::class, 'ringkasan'])->name('ringkasan');
    Route::get('/pendapatan-pajak', [FiskalController::class, 'pendapatan'])->name('pendapatan');
    Route::get('/belanja-serapan', [FiskalController::class, 'belanja'])->name('belanja');
    Route::get('/transfer-otsus', [FiskalController::class, 'transfer'])->name('transfer');
    Route::get('/pengadaan-aset', [FiskalController::class, 'pengadaan'])->name('pengadaan');
});
