<?php

use App\Http\Controllers\Pariwisata\PariwisataController;
use Illuminate\Support\Facades\Route;

// Modul Dinas Kebudayaan dan Pariwisata (Disbudpar) Aceh, 5 halaman
Route::prefix('Pariwisata')->name('pariwisata.')->group(function () {
    Route::get('/ringkasan', [PariwisataController::class, 'ringkasan'])->name('ringkasan');
    Route::get('/kunjungan', [PariwisataController::class, 'kunjungan'])->name('kunjungan');
    Route::get('/destinasi', [PariwisataController::class, 'destinasi'])->name('destinasi');
    Route::get('/kebudayaan', [PariwisataController::class, 'kebudayaan'])->name('kebudayaan');
    Route::get('/ekraf', [PariwisataController::class, 'ekraf'])->name('ekraf');
    // Alamat lama versi pertama, dialihkan supaya tautan lama tidak rusak
    Route::redirect('/budaya-ekraf', '/Pariwisata/kebudayaan', 301)->name('budaya-ekraf');
});
