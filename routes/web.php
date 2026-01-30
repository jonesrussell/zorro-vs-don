<?php

use App\Http\Controllers\Dashboard\AssetController;
use App\Http\Controllers\Dashboard\BuilderController;
use App\Http\Controllers\Dashboard\ComicController;
use App\Http\Controllers\Dashboard\DashboardController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::resource('comics', ComicController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::get('builder/{comic}', [BuilderController::class, 'show'])->name('builder.show');
    Route::put('builder/{comic}/save', [BuilderController::class, 'save'])->name('builder.save');
    Route::resource('assets', AssetController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('assets/search', [AssetController::class, 'search'])->name('assets.search');
});

require __DIR__.'/settings.php';
