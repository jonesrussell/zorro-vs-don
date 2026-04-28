<?php

use App\Http\Controllers\ComicController;
use App\Http\Controllers\Dashboard\AssetController;
use App\Http\Controllers\Dashboard\BuilderController;
use App\Http\Controllers\Dashboard\ComicController as DashboardComicController;
use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/comic/{slug}', [ComicController::class, 'show'])->name('comic.show');
Route::get('/archive', [ComicController::class, 'archive'])->name('archive');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::resource('comics', DashboardComicController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::get('builder/{comic}', [BuilderController::class, 'show'])->name('builder.show');
    Route::put('builder/{comic}/save', [BuilderController::class, 'save'])->name('builder.save');
    Route::post('builder/{comic}/publish', [BuilderController::class, 'publish'])->name('builder.publish');
    Route::post('builder/{comic}/render', [BuilderController::class, 'render'])->name('builder.render');
    Route::resource('assets', AssetController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('assets/search', [AssetController::class, 'search'])->name('assets.search');
});

require __DIR__.'/settings.php';
