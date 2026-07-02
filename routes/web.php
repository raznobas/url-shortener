<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\RedirectShortLinkController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::post('/dashboard/short-links', [DashboardController::class, 'store'])
        ->middleware('throttle:short-links-create')
        ->name('dashboard.short-links.store');
    Route::delete('/dashboard/short-links/{shortLink}', [DashboardController::class, 'destroy'])
        ->name('dashboard.short-links.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

Route::get('/{code}', RedirectShortLinkController::class)
    ->whereAlphaNumeric('code')
    ->where('code', '[A-Za-z0-9]{7}')
    ->middleware('throttle:short-links-redirect')
    ->name('short-links.redirect');
