<?php

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\HoldController;
use Illuminate\Support\Facades\Route;

Route::prefix('slots')->group(function () {
    Route::get('availability', AvailabilityController::class);
    Route::post('{slot}/hold', [HoldController::class, 'store']);
});

Route::prefix('holds')->group(function () {
    Route::post('{hold}/confirm', [HoldController::class, 'confirm']);
    Route::delete('{hold}', [HoldController::class, 'destroy']);
});
