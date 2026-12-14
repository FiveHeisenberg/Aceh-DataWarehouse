<?php

use App\Http\Controllers\Infrastruktur\InfrastrukturController;
use Illuminate\Support\Facades\Route;

Route::get('/Infrastruktur/overview', [InfrastrukturController::class, 'overview'])
    ->middleware('auth')
    ->name('infrastruktur.overview');

Route::get('/Infrastruktur/jalan-jembatan', [InfrastrukturController::class, 'jalanJembatan'])
    ->middleware('auth')
    ->name('infrastruktur.jalan-jembatan');

Route::get('/Infrastruktur/perumahan', [InfrastrukturController::class, 'perumahan'])
    ->middleware('auth')
    ->name('infrastruktur.perumahan');

Route::get('/Infrastruktur/pengairan', [InfrastrukturController::class, 'pengairan'])
    ->middleware('auth')
    ->name('infrastruktur.pengairan');

Route::get('/Infrastruktur/transportasi', [InfrastrukturController::class, 'transportasi'])
    ->middleware('auth')
    ->name('infrastruktur.transportasi');

Route::get('/Infrastruktur/daftar-aset', [InfrastrukturController::class, 'daftarAset'])
    ->middleware('auth')
    ->name('infrastruktur.daftar-aset');

Route::get('/Infrastruktur/detail-aset/{type}/{id}', [InfrastrukturController::class, 'detailAset'])
    ->whereIn('type', array_keys(\App\Services\InfrastrukturQueryService::GROUPS))
    ->whereNumber('id')
    ->middleware('auth')
    ->name('infrastruktur.detail-aset');
