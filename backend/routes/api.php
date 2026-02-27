<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\StatisticsController;
use App\Http\Controllers\Api\WatchlistController;
use App\Http\Controllers\Api\PriceAlertController;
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
Route::get('/products/{slug}', [ProductController::class, 'show']);

Route::get('/statistics', [StatisticsController::class, 'index']);

// Auth Routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Watchlist
    Route::get('/watchlist', [WatchlistController::class, 'index']);
    Route::post('/watchlist', [WatchlistController::class, 'store']);
    Route::delete('/watchlist/{id}', [WatchlistController::class, 'destroy']);

    // Price Alerts
    Route::get('/price-alerts', [PriceAlertController::class, 'index']);
    Route::post('/price-alerts', [PriceAlertController::class, 'store']);
    Route::delete('/price-alerts/{id}', [PriceAlertController::class, 'destroy']);
});
