<?php

use App\Http\Controllers\Api\V1\TicketController;
use App\Http\Controllers\Api\V1\TicketMessageController;
use App\Http\Middleware\Idempotency;
use Illuminate\Support\Facades\Route;

Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
Route::post('tickets', [TicketController::class, 'store'])
    ->middleware(['throttle:uploads', Idempotency::class])->name('tickets.store');
Route::get('tickets/{ticket}', [TicketController::class, 'show'])->whereNumber('ticket')->name('tickets.show');

Route::get('tickets/{ticket}/messages', [TicketMessageController::class, 'index'])
    ->whereNumber('ticket')->name('tickets.messages.index');
Route::post('tickets/{ticket}/messages', [TicketMessageController::class, 'store'])
    ->whereNumber('ticket')->middleware(Idempotency::class)->name('tickets.messages.store');
