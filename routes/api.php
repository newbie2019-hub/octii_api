<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CardController;
use App\Http\Controllers\Api\DeckController;
use App\Http\Controllers\Api\FocusHeatmapController;
use App\Http\Controllers\Api\FSRSSettingsController;
use App\Http\Controllers\Api\ImportController;
use App\Http\Controllers\Api\ReviewController;
use App\Http\Controllers\Api\StatisticsController;
use App\Http\Controllers\Api\TagController;
use App\Http\Controllers\Api\TempUploadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public authentication routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Social authentication routes
Route::get('/auth/{provider}/redirect', [AuthController::class, 'socialRedirect'])
    ->whereIn('provider', ['google', 'github']);
Route::get('/auth/{provider}/callback', [AuthController::class, 'socialCallback'])
    ->whereIn('provider', ['google', 'github']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth routes
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/unlink-social', [AuthController::class, 'unlinkSocialProvider']);
    Route::post('/auth/onboarding', [AuthController::class, 'updateOnboarding']);
    Route::post('/auth/onboarding/complete', [AuthController::class, 'completeOnboarding']);

    // Legacy user route (kept for backward compatibility)
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // Tag routes
    Route::apiResource('tags', TagController::class);

    // Deck routes
    Route::apiResource('decks', DeckController::class);

    // Card routes (nested resource under decks)
    Route::apiResource('decks.cards', CardController::class)->except(['create', 'edit']);
    Route::post('/decks/{deck}/cards/{card}/toggle-suspend', [CardController::class, 'toggleSuspend']);
    Route::post('/decks/{deck}/cards/bulk-delete', [CardController::class, 'bulkDestroy']);

    // Temporary upload routes
    Route::post('/upload/temp', [TempUploadController::class, 'store']);
    Route::delete('/upload/temp/{filename}', [TempUploadController::class, 'destroy']);

    // Import routes
    Route::post('/import', [ImportController::class, 'store']);
    Route::get('/import', [ImportController::class, 'index']);
    Route::get('/import/{id}', [ImportController::class, 'show']);

    // FSRS Review endpoints (rate limit: 1000/hour)
    Route::middleware('throttle:reviews')->group(function () {
        Route::get('/decks/{deck}/review/next', [ReviewController::class, 'getNextCard'])
            ->whereNumber('deck');
        Route::post('/cards/{card}/review', [ReviewController::class, 'submitReview'])
            ->whereNumber('card');
        Route::get('/cards/{card}/intervals', [ReviewController::class, 'getIntervals'])
            ->whereNumber('card');
        Route::get('/decks/{deck}/due', [ReviewController::class, 'getDueCount'])
            ->whereNumber('deck');
        Route::get('/user/forecast', [ReviewController::class, 'getForecast']);
    });

    // Statistics endpoints (rate limit: 60/minute)
    Route::middleware('throttle:statistics')->group(function () {
        Route::get('/decks/{deck}/statistics', [StatisticsController::class, 'getDeckStatistics']);
        Route::get('/user/statistics', [StatisticsController::class, 'getUserStatistics']);
        Route::get('/user/streak', [StatisticsController::class, 'getStreak']);
        Route::get('/user/study-history', [StatisticsController::class, 'getStudyHistory']);
    });

    // Focus Heatmap endpoints (rate limit: 60/minute)
    Route::middleware('throttle:statistics')->group(function () {
        Route::get('/user/focus-heatmap', [FocusHeatmapController::class, 'getHeatmap']);
        Route::get('/user/focus-heatmap/hourly', [FocusHeatmapController::class, 'getHourlyBreakdown']);
        Route::get('/user/focus-heatmap/productive-hours', [FocusHeatmapController::class, 'getMostProductiveHours']);
        Route::get('/user/focus-heatmap/insights', [FocusHeatmapController::class, 'getFocusInsights']);
        Route::post('/user/focus-heatmap/backfill', [FocusHeatmapController::class, 'backfillMetrics']);
    });

    // FSRS Settings endpoints (general rate limit)
    Route::get('/user/fsrs-settings', [FSRSSettingsController::class, 'getUserSettings']);
    Route::put('/user/fsrs-settings', [FSRSSettingsController::class, 'updateUserSettings']);
    Route::post('/user/fsrs-settings/reset', [FSRSSettingsController::class, 'resetUserSettings']);

    // Deck Preset endpoints
    Route::get('/decks/{deck}/preset', [FSRSSettingsController::class, 'getDeckPreset']);
    Route::put('/decks/{deck}/preset', [FSRSSettingsController::class, 'upsertDeckPreset']);
    Route::delete('/decks/{deck}/preset', [FSRSSettingsController::class, 'deleteDeckPreset']);
});
