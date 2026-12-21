<?php

use App\Http\Controllers\Dispenda\DispendaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Dispenda Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->prefix('Dispenda')->name('dispenda.')->group(function () {

    Route::get('/dashboard', [DispendaController::class, 'index'])
        ->name('dashboard');

    Route::get('/tren', [DispendaController::class, 'trenPendapatan'])
        ->name('tren');

    // KEPATUHAN & TUNGGAKAN PAJAK (baru) — alias lama /tagihan redirect ke sini
    Route::get('/kepatuhan', [DispendaController::class, 'kepatuhanTunggakan'])
        ->name('kepatuhan');
    Route::get('/kepatuhan-export', [DispendaController::class, 'exportKepatuhan'])
        ->name('kepatuhan.export');

    // Alias lama (redirect ke route baru)
    Route::get('/tagihan', function () {
        return redirect()->route('dispenda.kepatuhan');
    })->name('tagihan');
    Route::get('/tagihan-export', [DispendaController::class, 'exportTagihan'])
        ->name('tagihan.export');
    Route::get('/tagihan/{id}', [DispendaController::class, 'detailTagihan'])
        ->name('tagihan.detail');

    // POTENSI & SEBARAN OBJEK PAJAK (baru) — alias lama /objek-pajak redirect ke sini
    Route::get('/potensi-objek', [DispendaController::class, 'potensiObjekPajak'])
        ->name('potensi-objek');
    Route::get('/potensi-objek-export', [DispendaController::class, 'exportPotensiObjek'])
        ->name('potensi-objek.export');

    // Alias lama (redirect ke route baru)
    Route::get('/objek-pajak', function () {
        return redirect()->route('dispenda.potensi-objek');
    })->name('objek-pajak');
    Route::get('/objek-pajak-export', [DispendaController::class, 'exportObjekPajak'])
        ->name('objek-pajak.export');
    Route::get('/objek-pajak/{id}', [DispendaController::class, 'detailObjekPajak'])
        ->name('objek-pajak.detail');

});
