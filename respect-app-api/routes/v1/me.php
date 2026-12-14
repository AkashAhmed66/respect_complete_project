<?php

use App\Http\Controllers\Api\V1\MeController;
use Illuminate\Support\Facades\Route;

Route::get('me', [MeController::class, 'show'])->name('me.show');
Route::put('me/password', [MeController::class, 'changePassword'])->name('me.password');
Route::post('me/photo', [MeController::class, 'updatePhoto'])->middleware('throttle:uploads')->name('me.photo');
Route::put('me/device', [MeController::class, 'updateDevice'])->name('me.device');
Route::get('me/badges', [MeController::class, 'badges'])->name('me.badges');
Route::post('me/badges/{counter}/reset', [MeController::class, 'resetBadge'])->name('me.badges.reset');
