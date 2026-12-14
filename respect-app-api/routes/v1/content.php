<?php

use App\Http\Controllers\Api\V1\HappinessSurveyController;
use App\Http\Controllers\Api\V1\NoticeController;
use App\Http\Controllers\Api\V1\SurveyController;
use App\Http\Controllers\Api\V1\TipController;
use App\Http\Controllers\Api\V1\TrainingController;
use App\Http\Middleware\Idempotency;
use Illuminate\Support\Facades\Route;

// Read-only content, always filtered for the caller (see docs/API.md).
foreach (['notices' => NoticeController::class, 'tips' => TipController::class, 'trainings' => TrainingController::class] as $path => $controller) {
    Route::get($path, [$controller, 'index']);
    Route::get("$path/{id}", [$controller, 'show'])->whereNumber('id');
    Route::post("$path/{id}/seen", [$controller, 'seen'])->whereNumber('id');
}

Route::get('surveys', [SurveyController::class, 'index']);
Route::get('surveys/{id}', [SurveyController::class, 'show'])->whereNumber('id');
Route::post('surveys/{id}/attempts', [SurveyController::class, 'attempt'])->whereNumber('id')->middleware(Idempotency::class);

Route::get('happiness-surveys', [HappinessSurveyController::class, 'index']);
Route::get('happiness-surveys/{id}', [HappinessSurveyController::class, 'show'])->whereNumber('id');
Route::post('happiness-surveys/{id}/responses', [HappinessSurveyController::class, 'respond'])->whereNumber('id')->middleware(Idempotency::class);
