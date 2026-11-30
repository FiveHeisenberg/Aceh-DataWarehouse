<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

Route::get('/wajib-pajak', function () {
    return response()->json(DB::connection('mysql')->table('dwh.dim_wajib_pajak')->get());
});

Route::get('/tagihan', function () {
    return response()->json(DB::connection('mysql')->table('dwh.fact_tagihan')->get());
});

Route::get('/pembayaran', function () {
    return response()->json(DB::connection('mysql')->table('dwh.fact_pembayaran')->get());
});

Route::get('/objek-pajak', function () {
    return response()->json(DB::connection('mysql')->table('dwh.dim_objek_pajak')->get());
});
