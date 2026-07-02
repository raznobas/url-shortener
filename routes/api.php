<?php

use App\Http\Controllers\Api\ShortLinkController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    Route::get('short-links/{short_link}/clicks', [ShortLinkController::class, 'clicks'])
        ->name('short-links.clicks');

    Route::apiResource('short-links', ShortLinkController::class)
        ->only(['index', 'store', 'show', 'destroy']);
});
