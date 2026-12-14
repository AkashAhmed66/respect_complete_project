<?php

use Illuminate\Support\Facades\Route;

/*
| Versioned API. Each feature owns one file under routes/v1 so areas can evolve independently.
*/
Route::prefix('v1')->name('v1.')->group(function () {
    require __DIR__.'/v1/auth.php';

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        require __DIR__.'/v1/me.php';
        require __DIR__.'/v1/content.php';
        require __DIR__.'/v1/tickets.php';
    });
});

// Deprecated pre-v1 routes for already-installed app versions.
if (config('respect.legacy.enabled')) {
    require __DIR__.'/legacy.php';
}
