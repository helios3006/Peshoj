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
use Illuminate\Support\Facades\Artisan;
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

// Internal endpoints called by the scraper service after each scrape cycle.
// All share the scraper.secret middleware (verifies X-Scraper-Secret).
Route::middleware('scraper.secret')->group(function () {
    // Called last in the cycle. Backgrounded — nothing downstream waits on
    // it, and a 60k+ product reimport is too slow to hold the HTTP response
    // open for.
    Route::post('/internal/reindex', function (Request $request) {
        shell_exec('php -d memory_limit=1G artisan scout:import "App\Models\Product" --chunk=100 > /dev/null 2>&1 &');
        // Prices just changed — check whether any price alerts should fire
        shell_exec('php artisan price-alerts:check > /dev/null 2>&1 &');

        return response()->json(['status' => 'reindex started']);
    });

    // Called before /internal/reindex, to give products scraped this cycle
    // their English translations before they're indexed.
    //
    // Runs synchronously (not backgrounded) and blocks until done — the
    // scraper's entrypoint.sh calls this and only then calls /internal/reindex,
    // relying on that ordering so new products are indexed with name_en/
    // description_en already populated. A backgrounded translate here would
    // let reindex run first and index this cycle's products with null
    // English fields until the next cycle.
    //
    // Bounded per call rather than --all: a cycle that somehow adds tens of
    // thousands of products should spread the Anthropic spend across cycles
    // instead of spending it all at once unattended. Untranslated products are
    // simply picked up by the next cycle, and until then the API falls back to
    // their Albanian names.
    Route::post('/internal/translate', function (Request $request) {
        $limit = (int) $request->input('limit', 500);

        Artisan::call('products:translate', ['--limit' => $limit]);
        // New categories are rare, but this is a handful of rows and skips
        // anything already translated.
        Artisan::call('taxonomy:translate');

        return response()->json(['status' => 'translation completed', 'limit' => $limit]);
    });

    // Internal endpoint to trigger AI description and clean title generation for products.
    Route::post('/internal/generate-descriptions', function (Request $request) {
        $limit = (int) $request->input('limit', 100);

        shell_exec('php artisan products:generate-descriptions --limit='.escapeshellarg((string) $limit).' > /dev/null 2>&1 &');

        return response()->json(['status' => 'description generation started', 'limit' => $limit]);
    });

    // Folds products scraped from different stores under slightly different
    // titles (e.g. "SAMSUNG S25 ULTRA" vs "Samsung Galaxy S25 Ultra 512GB")
    // into one canonical product with multiple store prices — see
    // MergeDuplicateProducts for the (deliberately conservative) matching
    // rules. Backgrounded with a 1G memory limit like /internal/reindex: a
    // full-catalog scan OOMs at the default 128M (same issue as
    // scout:import — see CLAUDE.md) and can run past a normal request
    // timeout.
    //
    // Deliberately restricted to categories that have been manually
    // spot-checked clean against the matcher's known blind spots (decimal
    // screen sizes, letter-only edition/tier names like "Digital Edition"
    // or product-line codes like "SQUAD"/"CAMO", printer-style model codes
    // with multiple digit groups). Every other category surfaced at least
    // one wrongful-merge pattern when sampled — do not widen this list
    // without re-auditing a fresh dry run (no --force) for the category
    // first. Scans the whole category every cycle rather than just this
    // cycle's new products, since a duplicate pair can just as easily
    // involve an older product; nothing here is time-sensitive so a pair
    // missed this cycle is simply retried next time.
    Route::post('/internal/merge-duplicates', function (Request $request) {
        $safeCategories = ['telefona', 'laptop'];
        foreach ($safeCategories as $category) {
            $cmd = 'php -d memory_limit=1G artisan products:merge-duplicates --category='
                .escapeshellarg($category).' --force > /dev/null 2>&1';
            shell_exec($cmd.' &');
        }

        return response()->json(['status' => 'duplicate merge started', 'categories' => $safeCategories]);
    });
});

// Price/stock push updates from partner stores on a direct API + webhook
// integration (as opposed to being scraped). See PartnerWebhookController.
Route::post('/webhooks/stores/{store:slug}/prices', [PartnerWebhookController::class, 'handlePriceUpdate'])
    ->middleware('partner.webhook.signature');
