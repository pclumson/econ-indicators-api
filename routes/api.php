<?php

use App\Http\Controllers\Api\DataPointController;
use App\Http\Controllers\Api\IndicatorController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('tokens', [TokenController::class, 'store'])->middleware('throttle:login');

Route::apiResource('indicators', IndicatorController::class)->only(['index', 'show']);
Route::get('indicators/{indicator}/data-points.csv', [DataPointController::class, 'csv'])->name('data-points.csv');
Route::apiResource('indicators.data-points', DataPointController::class)->only(['index', 'show'])->scoped();

Route::middleware('auth:sanctum')->group(function () {
    Route::delete('tokens/current', [TokenController::class, 'destroy']);
    Route::apiResource('indicators', IndicatorController::class)->except(['index', 'show']);
    Route::apiResource('indicators.data-points', DataPointController::class)->except(['index', 'show'])->scoped();
});
