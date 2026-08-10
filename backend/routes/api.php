<?php

use App\Http\Controllers\Api\BannerController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\PartnerWebhookController;
use App\Http\Controllers\Api\PriceAlertController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ProductReviewController;
use App\Http\Controllers\Api\StatisticsController;
use App\Http\Controllers\Api\StoreRegistrationController;
use App\Http\Controllers\Api\WatchlistController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Routes
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/categories/{slug}', [CategoryController::class, 'show']);
Route::get('/categories/{slug}/products/popular', [ProductController::class, 'popularByCategory']);

Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/search', [ProductController::class, 'search']);
Route::get('/products/trending', [ProductController::class, 'trending']);
Route::get('/products/price-drops', [ProductController::class, 'priceDrops']);
Route::get('/products/top-discounts', [ProductController::class, 'topDiscounts']);
Route::get('/products/{slug}', [ProductController::class, 'show']);
Route::get('/products/{slug}/price-history', [ProductController::class, 'priceHistory']);
Route::get('/products/{slug}/reviews', [ProductReviewController::class, 'index']);

Route::get('/statistics', [StatisticsController::class, 'index']);

Route::get('/banners/{page}', [BannerController::class, 'show']);

Route::post('/store-registrations', [StoreRegistrationController::class, 'store']);

// Auth Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user/phone', [AuthController::class, 'updatePhone']);
    Route::put('/user/email', [AuthController::class, 'updateEmail']);
    Route::put('/user/password', [AuthController::class, 'updatePassword']);

    // Watchlist
    Route::get('/watchlist', [WatchlistController::class, 'index']);
    Route::post('/watchlist', [WatchlistController::class, 'store']);
    Route::delete('/watchlist/{id}', [WatchlistController::class, 'destroy']);

    // Price Alerts
    Route::get('/price-alerts', [PriceAlertController::class, 'index']);
    Route::post('/price-alerts', [PriceAlertController::class, 'store']);
    Route::put('/price-alerts/{id}', [PriceAlertController::class, 'update']);
    Route::delete('/price-alerts/{id}', [PriceAlertController::class, 'destroy']);

    // Product Reviews
    Route::post('/products/{slug}/reviews', [ProductReviewController::class, 'store']);
    Route::delete('/reviews/{id}', [ProductReviewController::class, 'destroy']);
});

// Internal endpoint called by the scraper service after each scrape cycle
Route::post('/internal/reindex', function (Request $request) {
    $secret = env('SCRAPER_SECRET', 'scraper-secret');
    if ($request->header('X-Scraper-Secret') !== $secret) {
        return response()->json(['error' => 'Unauthorized'], 401);
    }
    // Run in background so HTTP response returns immediately
    shell_exec('php -d memory_limit=1G artisan scout:import "App\Models\Product" --chunk=100 > /dev/null 2>&1 &');
    // Prices just changed — check whether any price alerts should fire
    shell_exec('php artisan price-alerts:check > /dev/null 2>&1 &');

    return response()->json(['status' => 'reindex started']);
});

// Price/stock push updates from partner stores on a direct API + webhook
// integration (as opposed to being scraped). See PartnerWebhookController.
Route::post('/webhooks/stores/{store:slug}/prices', [PartnerWebhookController::class, 'handlePriceUpdate'])
    ->middleware('partner.webhook.signature');
