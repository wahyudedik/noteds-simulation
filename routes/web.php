<?php

use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmbedController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\ForumController;
use App\Http\Controllers\ForumReplyController;
use App\Http\Controllers\ForumThreadController;
use App\Http\Controllers\ForumVoteController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\MarketplacePaymentController;
use App\Http\Controllers\MarketplaceReviewController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\SavedCollectionController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UserReportController;
use Illuminate\Support\Facades\Route;

// Health Check endpoint
Route::get('/health', HealthController::class)->name('health');

// Legal pages
Route::view('/kebijakan-privasi', 'pages.privacy-policy')->name('privacy-policy');
Route::view('/syarat-ketentuan', 'pages.terms-of-service')->name('terms-of-service');

// Landing page = simulation feed (like YouTube homepage)
Route::get('/', [SimulationController::class, 'index'])->name('home');

// Leaderboard (public)
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
Route::get('/leaderboard/creators', [LeaderboardController::class, 'creators'])->name('leaderboard.creators');

// AJAX Search API
Route::get('/api/search', [SimulationController::class, 'search'])->middleware('throttle:search')->name('simulations.search');

// Explore / Discover page
Route::get('/explore', [SimulationController::class, 'explore'])->name('simulations.explore');

// Public simulation routes
Route::get('/explore/{category}', [SimulationController::class, 'category'])->name('simulations.category');
// Tailwind CDN proxy — must be BEFORE {slug} routes to avoid wildcard capture
Route::get('/sim/tailwind-proxy.js', [SimulationController::class, 'tailwindProxy'])->name('simulations.tailwind-proxy');
Route::get('/sim/{slug}', [SimulationController::class, 'show'])->middleware('track.view')->name('simulations.show');
Route::get('/sim/{slug}/play', [SimulationController::class, 'play'])->middleware('track.play')->name('simulations.play');
Route::get('/sim/serve/{slug}/{path?}', [SimulationController::class, 'serve'])->name('simulations.serve')->where('path', '.*');

// Simulation Embed (public)
Route::get('/embed/{slug}', [EmbedController::class, 'show'])->name('embed.show');
Route::get('/embed/{slug}/code', [EmbedController::class, 'code'])->name('embed.code');

// Public creator profile (uses username for SEO-friendly URLs)
Route::get('/creator/{user:username}', [FollowController::class, 'profile'])->name('creators.show');

// Public Creator Program landing page
Route::get('/become-creator', [DashboardController::class, 'becomeCreatorPage'])->name('become-creator-page');

// Affiliate tracking (public)
Route::get('/ref/{code}', [AffiliateController::class, 'track'])->name('affiliate.track');

// Marketplace (public)
Route::get('/marketplace', [MarketplaceController::class, 'index'])->name('marketplace.index');
Route::post('/marketplace/callback', [MarketplacePaymentController::class, 'callback'])->middleware('throttle:action')->name('marketplace.callback');

// Marketplace Payment (auth required — must be before {slug} wildcard)
Route::middleware('auth')->group(function () {
    Route::post('/marketplace/{listing}/checkout', [MarketplacePaymentController::class, 'checkout'])->middleware('throttle:action')->name('marketplace.checkout');
    Route::get('/marketplace/success', [MarketplacePaymentController::class, 'success'])->name('marketplace.success');
    Route::get('/my-purchases', [MarketplacePaymentController::class, 'history'])->name('marketplace.history');
});

// Marketplace Reviews (AJAX — auth required)
Route::middleware('auth')->group(function () {
    Route::post('/marketplace/reviews', [MarketplaceReviewController::class, 'store'])->middleware('throttle:action')->name('marketplace.reviews.store');
    Route::put('/marketplace/reviews/{review}', [MarketplaceReviewController::class, 'update'])->name('marketplace.reviews.update');
    Route::delete('/marketplace/reviews/{review}', [MarketplaceReviewController::class, 'destroy'])->name('marketplace.reviews.destroy');
});

// Marketplace wildcard route (must be AFTER specific marketplace routes)
Route::get('/marketplace/{slug}', [MarketplaceController::class, 'show'])->name('marketplace.show');

// Auth routes (already registered by Breeze)

// Dashboard for regular users
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Become Creator
    Route::post('/become-creator', [DashboardController::class, 'becomeCreator'])->name('become-creator');
    Route::post('/cancel-application', [DashboardController::class, 'cancelApplication'])->name('cancel-application');

    // User Profile (My Profile with tabs)
    Route::get('/my-profile', [UserProfileController::class, 'index'])->name('user-profile.index');
    Route::get('/my-profile/{tab}', [UserProfileController::class, 'index'])->name('user-profile.tab');

    // Comments (AJAX-friendly)
    Route::post('/sim/{slug}/comments', [CommentController::class, 'store'])->middleware('throttle:comment')->name('comments.store');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');

    // Bookmarks (AJAX-friendly)
    Route::post('/bookmarks/toggle', [BookmarkController::class, 'toggle'])->middleware('throttle:action')->name('bookmarks.toggle');

    // Favorites (AJAX-friendly)
    Route::post('/favorites/{simulationId}/toggle', [FavoriteController::class, 'toggle'])->middleware('throttle:action')->name('favorites.toggle');

    // Share tracking (AJAX-friendly)
    Route::post('/sim/{simulationId}/share', [ShareController::class, 'track'])->middleware('throttle:action')->name('simulations.share');

    // Reactions (AJAX-friendly)
    Route::post('/reactions/toggle', [ReactionController::class, 'toggle'])->middleware('throttle:comment')->name('reactions.toggle');

    // Ratings (AJAX-friendly)
    Route::post('/ratings/store', [RatingController::class, 'store'])->middleware('throttle:comment')->name('ratings.store');

    // Follow/Unfollow creator
    Route::post('/follows/{user:username}/toggle', [FollowController::class, 'toggle'])->middleware('throttle:action')->name('follows.toggle');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::post('/notifications/{notification}/mark-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');

    // Collections
    Route::get('/my-collections', [CollectionController::class, 'index'])->name('collections.index');
    Route::get('/my-collections/create', [CollectionController::class, 'create'])->name('collections.create');
    Route::post('/my-collections', [CollectionController::class, 'store'])->name('collections.store');
    Route::get('/my-collections/{collection}/edit', [CollectionController::class, 'edit'])->name('collections.edit');
    Route::patch('/my-collections/{collection}', [CollectionController::class, 'update'])->name('collections.update');
    Route::delete('/my-collections/{collection}', [CollectionController::class, 'destroy'])->name('collections.destroy');
    Route::post('/collections/add-simulation', [CollectionController::class, 'addSimulation'])->name('collections.add-simulation');
    Route::post('/collections/remove-simulation', [CollectionController::class, 'removeSimulation'])->name('collections.remove-simulation');
    Route::get('/collections/search-simulations', [CollectionController::class, 'searchSimulations'])->name('collections.search-simulations');

    // Saved Collections (save/unsave other users' collections)
    Route::post('/saved-collections/{collectionId}/toggle', [SavedCollectionController::class, 'toggle'])->middleware('throttle:action')->name('saved-collections.toggle');
    Route::get('/my-saved-collections', [SavedCollectionController::class, 'index'])->name('saved-collections.index');

    // User Reports
    Route::post('/sim/{slug}/report', [UserReportController::class, 'store'])->middleware('throttle:comment')->name('reports.store');

    // Forum - Auth required routes
    Route::get('/forum/create', [ForumThreadController::class, 'create'])->name('forum.create');
    Route::post('/forum', [ForumThreadController::class, 'store'])->middleware('throttle:comment')->name('forum.store');
    Route::get('/forum/thread/{slug}/edit', [ForumThreadController::class, 'edit'])->name('forum.edit');
    Route::put('/forum/thread/{slug}', [ForumThreadController::class, 'update'])->name('forum.update');
    Route::delete('/forum/thread/{slug}', [ForumThreadController::class, 'destroy'])->name('forum.destroy');
    Route::post('/forum/thread/{slug}/reply', [ForumReplyController::class, 'store'])->middleware('throttle:comment')->name('forum.reply');
    Route::delete('/forum/replies/{reply}', [ForumReplyController::class, 'destroy'])->name('forum.reply.destroy');
    Route::post('/forum/replies/{reply}/accept', [ForumReplyController::class, 'accept'])->name('forum.reply.accept');
    Route::post('/forum/vote', [ForumVoteController::class, 'toggle'])->middleware('throttle:comment')->name('forum.vote');
    Route::post('/forum/thread/{slug}/lock', [ForumThreadController::class, 'lock'])->name('forum.lock');
    Route::post('/forum/thread/{slug}/pin', [ForumThreadController::class, 'pin'])->name('forum.pin');
});

// Forum - Public routes
Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');
Route::get('/forum/{category}', [ForumController::class, 'category'])->name('forum.category');
Route::get('/forum/thread/{slug}', [ForumThreadController::class, 'show'])->name('forum.show');

// Public collection view
Route::get('/collection/{slug}', [CollectionController::class, 'show'])->name('collections.show');

// ========== Split Route Files ==========
require __DIR__.'/studio.php';
require __DIR__.'/admin.php';
require __DIR__.'/api.php';

require __DIR__.'/auth.php';
