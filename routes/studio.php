<?php

use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\ExperienceBuilderController;
use App\Http\Controllers\PayoutController;
use App\Http\Controllers\StudioController;
use Illuminate\Support\Facades\Route;

// ========== Simulation Studio (Creator Side) ==========
Route::middleware(['auth', 'verified'])->prefix('studio')->name('studio.')->group(function () {
    // Dashboard
    Route::get('/', [StudioController::class, 'dashboard'])->name('dashboard');

    // Simulation CRUD
    Route::get('/simulations', [StudioController::class, 'simulations'])->name('simulations');
    Route::get('/simulations/create', [StudioController::class, 'create'])->name('simulations.create');
    Route::post('/simulations', [StudioController::class, 'store'])->name('simulations.store');
    Route::get('/simulations/{slug}/edit', [StudioController::class, 'edit'])->name('simulations.edit');
    Route::put('/simulations/{slug}', [StudioController::class, 'update'])->name('simulations.update');
    Route::delete('/simulations/{slug}', [StudioController::class, 'destroy'])->name('simulations.destroy');

    // Versioning & Analytics
    Route::get('/simulations/{slug}/versions', [StudioController::class, 'versions'])->name('simulations.versions');
    Route::post('/simulations/{slug}/versions', [StudioController::class, 'storeVersion'])->name('simulations.versions.store');
    Route::get('/simulations/{slug}/versions/{versionId}/download', [StudioController::class, 'downloadVersion'])->name('simulations.versions.download');
    Route::get('/simulations/{slug}/analytics', [StudioController::class, 'analytics'])->name('simulations.analytics');

    // Comments Moderation
    Route::get('/comments', [StudioController::class, 'comments'])->name('comments');
    Route::post('/comments/{commentId}/reply', [StudioController::class, 'replyComment'])->name('comments.reply');
    Route::post('/comments/{commentId}/pin', [StudioController::class, 'togglePinComment'])->name('comments.pin');
    Route::delete('/comments/{commentId}', [StudioController::class, 'destroyComment'])->name('comments.destroy');

    // Followers
    Route::get('/followers', [StudioController::class, 'followers'])->name('followers');

    // Broadcast Message
    Route::get('/followers/broadcast', [StudioController::class, 'showBroadcastForm'])->name('followers.broadcast');
    Route::post('/followers/broadcast', [StudioController::class, 'sendBroadcast'])
        ->middleware('throttle:broadcast')
        ->name('followers.broadcast.send');

    // Settings
    Route::get('/settings', [StudioController::class, 'settings'])->name('settings');
    Route::put('/settings', [StudioController::class, 'updateSettings'])->name('settings.update');

    // Creator Ads (Monetisasi)
    Route::get('/simulations/{slug}/ads', [StudioController::class, 'showAdSettings'])->name('simulations.ads');
    Route::post('/simulations/{slug}/ads', [StudioController::class, 'storeAd'])->name('simulations.ads.store');
    Route::delete('/simulations/{slug}/ads/{creatorAd}', [StudioController::class, 'destroyAd'])->name('simulations.ads.destroy');
    Route::get('/ads/revenue', [StudioController::class, 'adRevenue'])->name('ads-revenue');
    Route::get('/ads/revenue/detail', [StudioController::class, 'revenueDetail'])->name('ads-revenue.detail');

    // Marketplace Listing
    Route::get('/simulations/{slug}/marketplace', [StudioController::class, 'marketplaceSettings'])->name('simulations.marketplace');
    Route::post('/simulations/{slug}/marketplace', [StudioController::class, 'storeMarketplaceListing'])->name('simulations.marketplace.store');
    Route::put('/simulations/{slug}/marketplace', [StudioController::class, 'updateMarketplaceListing'])->name('simulations.marketplace.update');
    Route::delete('/simulations/{slug}/marketplace', [StudioController::class, 'removeFromMarketplace'])->name('simulations.marketplace.remove');

    // Payouts
    Route::get('/payouts', [PayoutController::class, 'index'])->name('payouts');
    Route::post('/payouts/request', [PayoutController::class, 'requestPayout'])->name('payouts.request');
    Route::get('/payment-settings', [PayoutController::class, 'paymentSettings'])->name('payment-settings');
    Route::put('/payment-settings', [PayoutController::class, 'updatePaymentSettings'])->name('payment-settings.update');

    // Affiliate Links
    Route::get('/affiliate', [AffiliateController::class, 'index'])->name('affiliate');
    Route::post('/affiliate/generate', [AffiliateController::class, 'generate'])->name('affiliate.generate');
    Route::delete('/affiliate/{link}', [AffiliateController::class, 'destroy'])->name('affiliate.destroy');

    // Experience Builder
    Route::prefix('builder')->name('builder.')->group(function () {
        Route::get('/', [ExperienceBuilderController::class, 'index'])->name('index');
        Route::get('/templates', [ExperienceBuilderController::class, 'templates'])->name('templates');
        Route::post('/projects', [ExperienceBuilderController::class, 'createProject'])->name('projects.create');
        Route::get('/projects/{project}/edit', [ExperienceBuilderController::class, 'edit'])->name('projects.edit');
        Route::put('/projects/{project}', [ExperienceBuilderController::class, 'update'])->name('projects.update');
        Route::post('/projects/{project}/preview', [ExperienceBuilderController::class, 'preview'])->name('projects.preview');
        Route::post('/projects/{project}/export', [ExperienceBuilderController::class, 'export'])->name('projects.export');
        Route::get('/projects/{project}/publish', [ExperienceBuilderController::class, 'publish'])->name('projects.publish');
        Route::post('/projects/{project}/publish', [ExperienceBuilderController::class, 'publishConfirm'])->name('projects.publish-confirm');
        Route::post('/projects/{project}/unpublish', [ExperienceBuilderController::class, 'unpublish'])->name('projects.unpublish');
        Route::delete('/projects/{project}', [ExperienceBuilderController::class, 'destroy'])->name('projects.destroy');
    });
});
