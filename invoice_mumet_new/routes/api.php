<?php

use App\Http\Controllers\Api\SyncController;
use Illuminate\Support\Facades\Route;

// Sinkronisasi dengan sistem gudang (step-stock). Lihat App\Services\WarehouseSync.
Route::middleware(['sync.token', 'throttle:120,1'])->prefix('sync')->group(function () {
    Route::post('/events', [SyncController::class, 'events']);
    Route::get('/changes', [SyncController::class, 'changes']);
    Route::get('/deliveries', [SyncController::class, 'deliveries']);
});
