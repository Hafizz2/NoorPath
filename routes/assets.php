<?php

use App\Http\Controllers\Web\AssetController;
use Illuminate\Support\Facades\Route;

// The app's cached styles, script and UI text (App\Support\AppAssets). No session or
// cookies here, so phones and the service worker can keep these files for a year.
Route::get('/assets/app.css', [AssetController::class, 'css'])->name('assets.app-css');
Route::get('/assets/app.js', [AssetController::class, 'js'])->name('assets.app-js');
Route::get('/assets/lang/{locale}.js', [AssetController::class, 'lang'])->name('assets.lang');

// The learner app's service worker (resources/js/app-sw.js), controlling /app.
Route::get('/app/sw.js', [AssetController::class, 'serviceWorker'])->name('assets.service-worker');
