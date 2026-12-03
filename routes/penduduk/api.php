<?php

use App\Http\Controllers\Penduduk\PendudukApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Penduduk Module
|--------------------------------------------------------------------------
|
| Base URL: /api/penduduk
|
*/

Route::prefix('penduduk')->group(function () {

    /**
     * GET /api/penduduk/tahun
     * Daftar tahun yang tersedia (untuk filter tahun)
     */
    Route::get('/tahun', [PendudukApiController::class, 'getTahun'])
        ->name('penduduk.api.tahun');

    /**
     * GET /api/penduduk/jumlah-penduduk
     * Jumlah penduduk (COUNT) per tahun
     */
    Route::get('/jumlah-penduduk', [PendudukApiController::class, 'getJumlahPenduduk'])
        ->name('penduduk.api.jumlah-penduduk');

    /**
     * GET /api/penduduk/map-jumlah-penduduk
     * Data per kabupaten untuk peta choropleth
     */
    Route::get('/map-jumlah-penduduk', [PendudukApiController::class, 'getMapData'])
        ->name('penduduk.api.map-jumlah-penduduk');

    /**
     * GET /api/penduduk/trend-pertumbuhan
     * List kabupaten (tanpa param) atau tren per tahun (dengan ?wilayah=)
     */
    Route::get('/trend-pertumbuhan', [PendudukApiController::class, 'getTrendPertumbuhan'])
        ->name('penduduk.api.trend-pertumbuhan');

    Route::get('/detail-penduduk', [PendudukApiController::class, 'getDetailPenduduk'])
        ->name('penduduk.api.detail-penduduk');

    /**
     * GET /api/penduduk/struktur-umur
     * Struktur kelompok umur berdasarkan range umur
     */
    Route::get('/struktur-umur', [PendudukApiController::class, 'getStrukturUmur'])
        ->name('penduduk.api.struktur-umur');

    /**
     * GET /api/penduduk/kartu-keluarga/summary
     * Ringkasan total KK per kabupaten, pertumbuhan, dan wilayah terbanyak (?tahun=)
     */
    Route::get('/kartu-keluarga/summary', [PendudukApiController::class, 'getKartuKeluargaSummary'])
        ->name('penduduk.api.kartu-keluarga.summary');

    /**
     * GET /api/penduduk/kartu-keluarga/trend
     * Tren jumlah KK per tahun
     */
    Route::get('/kartu-keluarga/trend', [PendudukApiController::class, 'getKartuKeluargaTrend'])
        ->name('penduduk.api.kartu-keluarga.trend');

    /**
     * GET /api/penduduk/kartu-keluarga/detail
     * Rincian jumlah KK per kabupaten/kota (?tahun=)
     */
    Route::get('/kartu-keluarga/detail', [PendudukApiController::class, 'getKartuKeluargaDetail'])
        ->name('penduduk.api.kartu-keluarga.detail');

    /**
     * GET /api/penduduk/kartu-keluarga/anggota
     * Analisis jumlah anggota per KK dan persebaran antar kabupaten/kota (?tahun=)
     */
    Route::get('/kartu-keluarga/anggota', [PendudukApiController::class, 'getKartuKeluargaAnggota'])
        ->name('penduduk.api.kartu-keluarga.anggota');

    /**
     * GET /api/penduduk/pyramid-umur
     * Data piramida penduduk: Kelompok umur (5-tahunan) x jenis kelamin (?tahun=)
     */
    Route::get('/pyramid-umur', [PendudukApiController::class, 'getPiramidaUmur'])
        ->name('penduduk.api.pyramid-umur');

    /**
     * GET /api/penduduk/status-perkawinan
     * Jumlah Penduduk berdasarkan status perkawinan (?tahun=)
     */
    Route::get('/status-perkawinan', [PendudukApiController::class, 'getStatusPerkawinan'])
        ->name('penduduk.api.status-perkawinan');

    /**
     * GET /api/penduduk/kepadatan-penduduk
     * Kepadatan penduduk per kabupaten/kota (jiwa/km²) (?tahun=)
     */
    Route::get('/kepadatan-penduduk', [PendudukApiController::class, 'getKepadatanPenduduk'])
        ->name('penduduk.api.kepadatan-penduduk');

    /**
     * GET /api/penduduk/komposisi-agama
     * Komposisi penduduk berdasarkan agama (?tahun=)
     */
    Route::get('/komposisi-agama', [PendudukApiController::class, 'getKomposisiAgama'])
        ->name('penduduk.api.komposisi-agama');

    /**
     * GET /api/penduduk/jumlah-kk
     */
    Route::get('/jumlah-kk', [PendudukApiController::class, 'getKartuKeluargaTotal'])
        ->name('penduduk.api.jumlah-kk');

});
