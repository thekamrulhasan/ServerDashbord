<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\JwtAuthController;

// Public API routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [JwtAuthController::class, 'login']);
    Route::post('/register', [JwtAuthController::class, 'register']);
});

// Protected API routes
Route::middleware('auth:api')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('/logout', [JwtAuthController::class, 'logout']);
        Route::post('/refresh', [JwtAuthController::class, 'refresh']);
        Route::get('/me', [JwtAuthController::class, 'me']);
    });

    // Server API
    Route::apiResource('servers', \App\Http\Controllers\ServerController::class);
    Route::get('servers/{server}/metrics', [\App\Http\Controllers\ServerController::class, 'metrics']);

    // Deployment API
    Route::apiResource('deployments', \App\Http\Controllers\DeploymentController::class)->except(['update']);

    // Logs API
    Route::get('logs', [\App\Http\Controllers\LogController::class, 'index']);

    // Alerts API
    Route::apiResource('alerts', \App\Http\Controllers\AlertController::class)->except(['update']);
    Route::put('alerts/{alert}/acknowledge', [\App\Http\Controllers\AlertController::class, 'acknowledge']);
    Route::put('alerts/{alert}/resolve', [\App\Http\Controllers\AlertController::class, 'resolve']);

    // Notifications API
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index']);
    Route::get('notifications/unread', [\App\Http\Controllers\NotificationController::class, 'getUnread']);
    Route::put('notifications/{notification}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead']);
    Route::put('notifications/read-all', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead']);

    // Users API (admin only)
    Route::middleware('role:Admin')->group(function () {
        Route::apiResource('users', \App\Http\Controllers\UserController::class);
        Route::put('users/{user}/toggle-active', [\App\Http\Controllers\UserController::class, 'toggleActive']);
    });
});
