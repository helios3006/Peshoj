<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\ClickTrackingController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

Route::get('/go/{price}', [ClickTrackingController::class, 'redirect'])->name('click.redirect');
Route::get('/conversion', [ClickTrackingController::class, 'conversion'])->name('click.conversion');
