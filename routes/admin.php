<?php

use App\Http\Controllers\Admin\AdAnalyticsController as AdminAdAnalyticsController;
use App\Http\Controllers\Admin\AdController as AdminAdController;
use App\Http\Controllers\Admin\AdNetworkController as AdminAdNetworkController;
use App\Http\Controllers\Admin\AnalyticsController as AdminAnalyticsController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\CertificationController as AdminCertificationController;
use App\Http\Controllers\Admin\ChallengeController as AdminChallengeController;
use App\Http\Controllers\Admin\CreatorAdController as AdminCreatorAdController;
use App\Http\Controllers\Admin\CreatorController as AdminCreatorController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmbedAdminController as AdminEmbedController;
use App\Http\Controllers\Admin\ErrorLogController as AdminErrorLogController;
use App\Http\Controllers\Admin\MarketplaceController as AdminMarketplaceController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ScanController as AdminScanController;
use App\Http\Controllers\Admin\SeoController as AdminSeoController;
use App\Http\Controllers\Admin\SimulationController as AdminSimulationController;
use App\Http\Controllers\Admin\SponsorController as AdminSponsorController;
use App\Http\Controllers\Admin\SponsorshipController as AdminSponsorshipController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Admin\VerificationLogController as AdminVerificationLogController;
use App\Http\Middleware\CheckRole;
use Illuminate\Support\Facades\Route;

// Admin routes (superadmin + admin)
Route::middleware(['auth', CheckRole::class.':superadmin,admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::resource('simulations', AdminSimulationController::class);
    Route::post('/simulations/{simulation}/toggle-publish', [AdminSimulationController::class, 'togglePublish'])->name('simulations.toggle-publish');
    Route::post('/simulations/{simulation}/toggle-featured', [AdminSimulationController::class, 'toggleFeatured'])->name('simulations.toggle-featured');

    // User Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}/role', [AdminUserController::class, 'updateRole'])->name('users.update-role');
    Route::post('/users/{user}/approve-creator', [AdminUserController::class, 'approveCreator'])->name('users.approve-creator');
    Route::post('/users/{user}/verify-creator', [AdminUserController::class, 'verifyCreator'])->name('users.verify-creator');
    Route::post('/users/{user}/revoke-verification', [AdminUserController::class, 'revokeVerification'])->name('users.revoke-verification');
    Route::post('/users/{user}/verify-email', [AdminUserController::class, 'verifyEmail'])->name('users.verify-email');
    Route::patch('/users/{user}/deactivate', [AdminUserController::class, 'deactivate'])->name('users.deactivate');
    Route::patch('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    // Category Management
    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories.index');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    // Reports
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{report}', [AdminReportController::class, 'show'])->name('reports.show');
    Route::patch('/reports/{report}/review', [AdminReportController::class, 'review'])->name('reports.review');
    Route::post('/reports/bulk-action', [AdminReportController::class, 'bulkAction'])->name('reports.bulk-action');

    // Security Scans
    Route::get('/scans', [AdminScanController::class, 'index'])->name('scans.index');
    Route::get('/scans/{log}', [AdminScanController::class, 'show'])->name('scans.show');
    Route::post('/scans/{simulation}/auto-scan', [AdminScanController::class, 'autoScan'])->name('scans.auto-scan');
    Route::post('/scans/{simulation}/manual-review', [AdminScanController::class, 'manualReview'])->name('scans.manual-review');

    // Error Logs
    Route::get('/logs', [AdminErrorLogController::class, 'index'])->name('logs.index');
    Route::post('/logs/clear', [AdminErrorLogController::class, 'clear'])->name('logs.clear');
    Route::get('/logs/download', [AdminErrorLogController::class, 'download'])->name('logs.download');
    Route::get('/logs/{id}', [AdminErrorLogController::class, 'show'])->name('logs.show')->where('id', '[0-9]+');

    // Verification & Account Status Audit Trail
    Route::get('/verification-logs', [AdminVerificationLogController::class, 'index'])->name('verification-logs.index');

    // Platform Ads Management
    Route::get('/ads', [AdminAdController::class, 'index'])->name('ads.index');
    Route::get('/ads/create', [AdminAdController::class, 'create'])->name('ads.create');
    Route::post('/ads', [AdminAdController::class, 'store'])->name('ads.store');
    Route::get('/ads/{ad}/edit', [AdminAdController::class, 'edit'])->name('ads.edit');
    Route::put('/ads/{ad}', [AdminAdController::class, 'update'])->name('ads.update');
    Route::delete('/ads/{ad}', [AdminAdController::class, 'destroy'])->name('ads.destroy');
    Route::post('/ads/{ad}/toggle', [AdminAdController::class, 'toggle'])->name('ads.toggle');

    // Creator Ads Review
    Route::get('/creator-ads', [AdminCreatorAdController::class, 'index'])->name('creator-ads.index');
    Route::get('/creator-ads/{creatorAd}', [AdminCreatorAdController::class, 'show'])->name('creator-ads.show');
    Route::post('/creator-ads/{creatorAd}/approve', [AdminCreatorAdController::class, 'approve'])->name('creator-ads.approve');
    Route::post('/creator-ads/{creatorAd}/reject', [AdminCreatorAdController::class, 'reject'])->name('creator-ads.reject');
    Route::post('/creator-ads/{creatorAd}/flag', [AdminCreatorAdController::class, 'flag'])->name('creator-ads.flag');

    // Creator Management
    Route::get('/creators', [AdminCreatorController::class, 'index'])->name('creators.index');
    Route::get('/creators/{creator}', [AdminCreatorController::class, 'show'])->name('creators.show');
    Route::put('/creators/{creator}/reputation', [AdminCreatorController::class, 'updateReputation'])->name('creators.update-reputation');
    Route::post('/creators/{creator}/toggle-suspend', [AdminCreatorController::class, 'toggleSuspend'])->name('creators.toggle-suspend');

    // Creator Applications
    Route::get('/creator-applications', [AdminCreatorController::class, 'applications'])->name('creators.applications');
    Route::post('/creator-applications/{application}/approve', [AdminCreatorController::class, 'approveApplication'])->name('creators.applications.approve');
    Route::post('/creator-applications/{application}/reject', [AdminCreatorController::class, 'rejectApplication'])->name('creators.applications.reject');

    // Payout Management
    Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::get('/payouts/{payout}', [AdminPayoutController::class, 'show'])->name('payouts.show');
    Route::post('/payouts/{payout}/approve', [AdminPayoutController::class, 'approve'])->name('payouts.approve');
    Route::post('/payouts/{payout}/mark-paid', [AdminPayoutController::class, 'markPaid'])->name('payouts.mark-paid');
    Route::post('/payouts/{payout}/reject', [AdminPayoutController::class, 'reject'])->name('payouts.reject');

    // SEO Management
    Route::get('/seo', [AdminSeoController::class, 'index'])->name('seo.index');
    Route::get('/seo/create', [AdminSeoController::class, 'create'])->name('seo.create');
    Route::post('/seo', [AdminSeoController::class, 'store'])->name('seo.store');
    Route::get('/seo/{seo}/edit', [AdminSeoController::class, 'edit'])->name('seo.edit');
    Route::put('/seo/{seo}', [AdminSeoController::class, 'update'])->name('seo.update');
    Route::delete('/seo/{seo}', [AdminSeoController::class, 'destroy'])->name('seo.destroy');
    Route::post('/seo/sitemap/regenerate', [AdminSeoController::class, 'regenerateSitemap'])->name('seo.sitemap.regenerate');

    // Platform Analytics
    Route::get('/analytics', [AdminAnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/users', [AdminAnalyticsController::class, 'users'])->name('analytics.users');
    Route::get('/analytics/revenue', [AdminAnalyticsController::class, 'revenue'])->name('analytics.revenue');

    // Ad Network Settings (Global Configuration)
    Route::get('/ad-networks', [AdminAdNetworkController::class, 'index'])->name('ad-networks.index');
    Route::get('/ad-networks/{network}/edit', [AdminAdNetworkController::class, 'edit'])->name('ad-networks.edit');
    Route::put('/ad-networks/{network}', [AdminAdNetworkController::class, 'update'])->name('ad-networks.update');
    Route::post('/ad-networks/{network}/toggle', [AdminAdNetworkController::class, 'toggle'])->name('ad-networks.toggle');
    Route::get('/ad-networks/ads-txt', [AdminAdNetworkController::class, 'adsTxt'])->name('ad-networks.ads-txt');
    Route::post('/ad-networks/ads-txt', [AdminAdNetworkController::class, 'saveAdsTxt'])->name('ad-networks.ads-txt.save');

    // Ad Analytics
    Route::get('/ad-analytics', [AdminAdAnalyticsController::class, 'index'])->name('ad-analytics.index');

    // Embed Management
    Route::get('/embeds', [AdminEmbedController::class, 'index'])->name('embeds.index');

    // Marketplace Management
    Route::get('/marketplace', [AdminMarketplaceController::class, 'index'])->name('marketplace.index');
    Route::get('/marketplace/{listing}', [AdminMarketplaceController::class, 'show'])->name('marketplace.show');
    Route::post('/marketplace/{listing}/toggle', [AdminMarketplaceController::class, 'toggle'])->name('marketplace.toggle');

    // Challenge Management
    Route::get('/challenges', [AdminChallengeController::class, 'index'])->name('challenges.index');
    Route::get('/challenges/create', [AdminChallengeController::class, 'create'])->name('challenges.create');
    Route::post('/challenges', [AdminChallengeController::class, 'store'])->name('challenges.store');
    Route::get('/challenges/{challenge}', [AdminChallengeController::class, 'show'])->name('challenges.show');
    Route::get('/challenges/{challenge}/edit', [AdminChallengeController::class, 'edit'])->name('challenges.edit');
    Route::put('/challenges/{challenge}', [AdminChallengeController::class, 'update'])->name('challenges.update');
    Route::delete('/challenges/{challenge}', [AdminChallengeController::class, 'destroy'])->name('challenges.destroy');
    Route::post('/challenges/{challenge}/entries/{entry}/score', [AdminChallengeController::class, 'scoreEntry'])->name('challenges.score-entry');

    // Certification Management
    Route::get('/certifications', [AdminCertificationController::class, 'index'])->name('certifications.index');
    Route::post('/certifications/award', [AdminCertificationController::class, 'award'])->name('certifications.award');
    Route::patch('/certifications/{certification}/revoke', [AdminCertificationController::class, 'revoke'])->name('certifications.revoke');

    // Sponsor Management
    Route::get('/sponsors', [AdminSponsorController::class, 'index'])->name('sponsors.index');
    Route::get('/sponsors/create', [AdminSponsorController::class, 'create'])->name('sponsors.create');
    Route::post('/sponsors', [AdminSponsorController::class, 'store'])->name('sponsors.store');
    Route::get('/sponsors/{sponsor}', [AdminSponsorController::class, 'show'])->name('sponsors.show');
    Route::get('/sponsors/{sponsor}/edit', [AdminSponsorController::class, 'edit'])->name('sponsors.edit');
    Route::put('/sponsors/{sponsor}', [AdminSponsorController::class, 'update'])->name('sponsors.update');
    Route::get('/sponsors/{sponsor}/report', [AdminSponsorController::class, 'report'])->name('sponsors.report');

    // Sponsorship Management
    Route::get('/sponsorships', [AdminSponsorshipController::class, 'index'])->name('sponsorships.index');
    Route::get('/sponsorships/create', [AdminSponsorshipController::class, 'create'])->name('sponsorships.create');
    Route::post('/sponsorships', [AdminSponsorshipController::class, 'store'])->name('sponsorships.store');
    Route::get('/sponsorships/{sponsorship}', [AdminSponsorshipController::class, 'show'])->name('sponsorships.show');
    Route::get('/sponsorships/{sponsorship}/edit', [AdminSponsorshipController::class, 'edit'])->name('sponsorships.edit');
    Route::put('/sponsorships/{sponsorship}', [AdminSponsorshipController::class, 'update'])->name('sponsorships.update');
    Route::post('/sponsorships/{sponsorship}/approve', [AdminSponsorshipController::class, 'approve'])->name('sponsorships.approve');
    Route::post('/sponsorships/{sponsorship}/pause', [AdminSponsorshipController::class, 'pause'])->name('sponsorships.pause');
    Route::post('/sponsorships/{sponsorship}/resume', [AdminSponsorshipController::class, 'resume'])->name('sponsorships.resume');
    Route::post('/sponsorships/{sponsorship}/complete', [AdminSponsorshipController::class, 'complete'])->name('sponsorships.complete');

    // Sponsorship Invoices
    Route::get('/sponsorships/{sponsorship}/invoices', [AdminSponsorshipController::class, 'invoices'])->name('sponsorships.invoices');
    Route::post('/sponsorships/{sponsorship}/invoices', [AdminSponsorshipController::class, 'createInvoice'])->name('sponsorships.invoices.create');
    Route::patch('/invoices/{invoice}/send', [AdminSponsorshipController::class, 'sendInvoice'])->name('invoices.send');
    Route::patch('/invoices/{invoice}/mark-paid', [AdminSponsorshipController::class, 'markInvoicePaid'])->name('invoices.mark-paid');
});
