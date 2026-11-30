<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Dispenda\DispendaController;

/*
|--------------------------------------------------------------------------
| API Routes - Dispenda Module
|--------------------------------------------------------------------------
|
| Base URL: /api/dispenda
|
*/

Route::prefix('dispenda')->group(function () {

    /**
     * GET /api/dispenda/wajib-pajak
     * Data wajib pajak dari DWH
     */
    Route::get('/wajib-pajak', function () {
        return response()->json(DB::connection('mysql')->table('dwh.dim_dispenda_wajib_pajak')->get());
    });

    /**
     * GET /api/dispenda/tagihan
     * Data tagihan dari DWH
     */
    Route::get('/tagihan', function () {
        return response()->json(DB::connection('mysql')->table('dwh.fact_dispenda_tagihan')->get());
    });

    /**
     * GET /api/dispenda/pembayaran
     * Data pembayaran dari DWH
     */
    Route::get('/pembayaran', function () {
        return response()->json(DB::connection('mysql')->table('dwh.fact_dispenda_pembayaran')->get());
    });

    /**
     * GET /api/dispenda/objek-pajak
     * Data objek pajak dari DWH
     */
    Route::get('/objek-pajak', function () {
        return response()->json(DB::connection('mysql')->table('dwh.dim_dispenda_objek_pajak')->get());
    });

    /**
     * GET /api/dispenda/kategori-pajak
     * Data kategori pajak dari DWH
     */
    Route::get('/kategori-pajak', function () {
        return response()->json(DB::connection('mysql')->table('dwh.dim_dispenda_kategori_pajak')->get());
    });

    /**
     * GET /api/dispenda/wilayah
     * Data wilayah (kabupaten/kota) dari DWH
     */
    Route::get('/wilayah', function () {
        return response()->json(DB::connection('mysql')->table('dwh.dim_dukcapil_kabupaten_kota')->get());
    });

});