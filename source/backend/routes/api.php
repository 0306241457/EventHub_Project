<?php

use App\Http\Controllers\Api\V1\AdminController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CheckInController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\StatisticsController;
use App\Http\Controllers\Api\V1\SurveyController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::middleware('throttle:auth')->group(function () {
        Route::post('register', [AuthController::class, 'register']);
        Route::post('login', [AuthController::class, 'login']);
    });
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
    });
});

Route::pattern('event', '[0-9]+');
Route::get('events', [EventController::class, 'index']);
Route::get('events/{event}', [EventController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('organizer/events', [EventController::class, 'organizerIndex']);
    Route::post('events', [EventController::class, 'store']);
    Route::patch('events/{event}', [EventController::class, 'update']);
    Route::post('events/{event}/publish', [EventController::class, 'publish']);
    Route::post('events/{event}/cancel', [EventController::class, 'cancel']);
    Route::post('events/{event}/registrations', [RegistrationController::class, 'store'])->middleware('throttle:registration');
    Route::get('me/registrations', [RegistrationController::class, 'mine']);
    Route::get('me/registrations/{registration}/ticket', [TicketController::class, 'show']);
    Route::post('me/registrations/{registration}/resend-email', [TicketController::class, 'resend'])->middleware('throttle:ticket-email');
    Route::post('me/registrations/{registration}/cancel', [RegistrationController::class, 'cancel']);
    Route::get('events/{event}/registrations', [RegistrationController::class, 'attendees']);
    Route::post('events/{event}/check-in', CheckInController::class)->middleware('throttle:check-in');
    Route::post('events/{event}/survey', [SurveyController::class, 'store']);
    Route::patch('events/{event}/survey', [SurveyController::class, 'update']);
    Route::get('events/{event}/survey', [SurveyController::class, 'show']);
    Route::post('events/{event}/survey/responses', [SurveyController::class, 'submit']);
    Route::get('events/{event}/survey/results', [SurveyController::class, 'results']);
    Route::get('events/{event}/stats', StatisticsController::class);
    Route::get('admin/users', [AdminController::class, 'users']);
    Route::patch('admin/users/{user}/role', [AdminController::class, 'changeRole']);
    Route::get('admin/events', [AdminController::class, 'events']);
});
