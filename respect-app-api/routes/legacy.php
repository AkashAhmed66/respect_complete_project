<?php

use App\Http\Controllers\Legacy\AuthController;
use App\Http\Controllers\Legacy\ContentController;
use App\Http\Controllers\Legacy\NotificationController;
use App\Http\Controllers\Legacy\ResponseController;
use App\Http\Controllers\Legacy\TicketController;
use App\Http\Middleware\LegacyDeprecation;
use Illuminate\Support\Facades\Route;

/*
| Deprecated pre-v1 routes, kept ONLY so app versions already installed keep working
| (LEGACY_API_ENABLED). They return the same JSON as before, identify the user by an id in the request
| (no token) and are therefore unsafe by design: disable them once old apps are retired. New code uses /api/v1.
*/
Route::middleware(['throttle:legacy', LegacyDeprecation::class])->group(function () {
    // Account
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('change-pass', [AuthController::class, 'changePassword']);
    Route::post('change-profile', [AuthController::class, 'changeProfile'])->middleware('throttle:uploads');

    // Content, per factory
    Route::get('notice/{factoryId}', [ContentController::class, 'notices'])->whereNumber('factoryId');
    Route::get('tips/{factoryId}', [ContentController::class, 'tips'])->whereNumber('factoryId');
    Route::get('training/{factoryId}', [ContentController::class, 'trainings'])->whereNumber('factoryId');
    Route::get('survey/{factoryId}', [ContentController::class, 'surveys'])->whereNumber('factoryId');
    Route::get('happiness/{factoryId}', [ContentController::class, 'happiness'])->whereNumber('factoryId');

    // Grievances
    Route::get('tickets/{userId}', [TicketController::class, 'forUser'])->whereNumber('userId');
    Route::post('tickets', [TicketController::class, 'store'])->middleware('throttle:uploads');
    Route::get('ticket-responses/{ticketId}', [TicketController::class, 'messages'])->whereNumber('ticketId');
    Route::post('ticket-responses', [TicketController::class, 'storeMessage']);

    // Seen markers and badges
    Route::get('notification-queue', [NotificationController::class, 'index']);
    Route::post('notification-queue', [NotificationController::class, 'store']);
    Route::get('get-notification-count/userId/{userId}', [NotificationController::class, 'counts'])->whereNumber('userId');
    Route::post('flush-notification-count', [NotificationController::class, 'flush']);

    // Survey / satisfaction responses. NOTE the literal `$` before each id: that is the old route's real URL.
    Route::get('surveyResponse/userId/${userId}/surveyId/${surveyId}', [ResponseController::class, 'surveyAnswered'])
        ->whereNumber(['userId', 'surveyId']);
    Route::get('surveyResponse', [ResponseController::class, 'listAll']);
    Route::post('surveyResponse', [ResponseController::class, 'storeSurvey']);
    Route::get('happinessResponse', [ResponseController::class, 'listAll']);
    Route::post('happinessResponse', [ResponseController::class, 'storeHappiness']);
    Route::post('happyResponse', [ResponseController::class, 'happinessAnswered']);
});
