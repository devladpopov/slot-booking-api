<?php

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\HoldController;
use Illuminate\Support\Facades\Route;

Route::prefix('slots')->group(function () {
    Route::get('availability', AvailabilityController::class);
    Route::post('{slot}/hold', [HoldController::class, 'store']);
});

Route::prefix('holds')->group(function () {
    Route::get('/', [HoldController::class, 'index']);
    Route::post('{hold}/confirm', [HoldController::class, 'confirm']);
    Route::delete('{hold}', [HoldController::class, 'destroy']);
});

Route::post('admin/reset', function () {
    Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
    return response()->json(['message' => 'Database reset complete']);
});
