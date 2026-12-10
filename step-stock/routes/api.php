<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BarangApiController;
use App\Http\Controllers\Api\OrderApiController;

Route::middleware(['api'])->group(function () {
    // API untuk project maintenance
    Route::get('/barang/box-only', [BarangApiController::class, 'getBarangBoxOnly']);
    Route::get('/barang/search', [BarangApiController::class, 'searchBarang']);

    Route::post('/orders', [OrderApiController::class, 'store']);           // Create order
    Route::get('/orders/{order_id}', [OrderApiController::class, 'show']);
});