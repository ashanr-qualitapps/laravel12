<?php

use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get(
    '/user',
    function (Request $request) {
        return $request->user();
    }
);

Route::apiResource('v1/users', UserController::class);

Route::post('/v1/register', [UserController::class, 'register']);

// Notification routes
Route::post('/v1/notifications/send', [NotificationController::class, 'send']);
Route::get('/v1/notifications', [NotificationController::class, 'index']);
Route::get('/v1/notifications/unread-count', [NotificationController::class, 'unreadCount']);
Route::post('/v1/notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead']);
Route::post('/v1/notifications/mark-all-as-read', [NotificationController::class, 'markAllAsRead']);
