<?php

use App\Http\Controllers\Dinsos\DinsosController;
use Illuminate\Support\Facades\Route;

Route::prefix('Dinsos')->name('dinsos.')->group(function () {
    Route::get('/ringkasan-sosial', [DinsosController::class, 'ringkasan'])->name('ringkasan');
    Route::get('/data-ppks', [DinsosController::class, 'ppks'])->name('ppks');
    Route::get('/program-bansos', [DinsosController::class, 'bansos'])->name('bansos');
    Route::get('/rumah-tangga-psks', [DinsosController::class, 'rumahTangga'])->name('rumah-tangga');
});
