<?php

use App\Http\Controllers\AdTrackingController;
use App\Http\Controllers\Api\SimulationController;
use Illuminate\Support\Facades\Route;

// ========== Public REST API ==========
Route::prefix('api')->middleware('throttle:api')->name('api.')->group(function () {
    Route::get('/simulations', [SimulationController::class, 'index'])->name('simulations.index');
    Route::get('/simulations/{slug}', [SimulationController::class, 'show'])->name('simulations.show');
    Route::get('/simulations/{slug}/comments', [SimulationController::class, 'comments'])->name('simulations.comments');
    Route::get('/trending', [SimulationController::class, 'trending'])->name('trending');
    Route::get('/categories', [SimulationController::class, 'categories'])->name('categories');
    Route::get('/creator/{user:username}/simulations', [SimulationController::class, 'creatorSimulations'])->name('creator.simulations');
});

// ========== Ad Tracking API (AJAX) ==========
Route::post('/api/ads/impression', [AdTrackingController::class, 'recordImpression'])->middleware(['auth', 'throttle:api'])->name('api.ads.impression');
Route::post('/api/ads/click', [AdTrackingController::class, 'recordClick'])->middleware(['auth', 'throttle:api'])->name('api.ads.click');
