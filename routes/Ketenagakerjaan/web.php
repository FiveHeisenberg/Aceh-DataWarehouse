<?php

use App\Http\Controllers\Ketenagakerjaan\KetenagakerjaanController as Labor;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('Ketenagakerjaan')->name('tenaga.')->group(function () {
    foreach (Labor::PAGES as $slug => $title) {
        Route::get($slug, [Labor::class, 'dashboard'])->name($slug);
    }
    Route::get('daftar-catatan', [Labor::class, 'records'])->name('daftar');
    Route::get('detail-catatan/{type}/{id}', [Labor::class, 'detail'])
        ->whereIn('type', ['lowongan', 'pelatihan', 'kasus'])->whereNumber('id')->name('detail');
});
