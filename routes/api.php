<?php

use App\Http\Controllers\Api\V1Controller as Api;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| JSON API v1 for the Android / iOS apps
|--------------------------------------------------------------------------
| Base URL: /api/v1. Send "Accept: application/json".
| Protected routes need "Authorization: Bearer {token}" from /auth/login.
| Full reference: docs/API.md
*/
Route::prefix('v1')->middleware('throttle:api')->group(function () {
    Route::get('config', [Api::class, 'config']);
    Route::get('home', [Api::class, 'home']);
    Route::get('categories', [Api::class, 'categories']);
    Route::get('courses', [Api::class, 'courses']);
    Route::get('courses/{slug}', [Api::class, 'course']);
    Route::get('books', [Api::class, 'books']);
    Route::get('books/{slug}', [Api::class, 'book']);
    Route::get('notices', [Api::class, 'notices']);
    Route::get('notices/{slug}', [Api::class, 'notice']);
    Route::get('resources', [Api::class, 'resources']);
    Route::get('resources/{slug}', [Api::class, 'resource']);
    Route::get('resources/{slug}/file', [Api::class, 'resourceFile'])->name('api.resources.file');
    Route::get('exams', [Api::class, 'exams']);
    Route::get('exams/{slug}', [Api::class, 'exam']);
    Route::post('exams/{slug}/start', [Api::class, 'startExam'])->middleware('throttle:12,1');
    Route::get('attempts/{token}', [Api::class, 'attempt']);
    Route::post('attempts/{token}/answer', [Api::class, 'answer']);
    Route::post('attempts/{token}/submit', [Api::class, 'submitExam']);
    Route::post('cart/quote', [Api::class, 'quote']);
    Route::post('orders', [Api::class, 'placeOrder'])->middleware('throttle:8,1');
    Route::get('orders/track', [Api::class, 'trackOrder'])->middleware('throttle:30,1');

    Route::post('auth/register', [Api::class, 'register'])->middleware('throttle:6,1');
    Route::post('auth/login', [Api::class, 'login'])->middleware('throttle:10,1');

    Route::middleware(['auth:sanctum', 'student'])->group(function () {
        Route::post('auth/logout', [Api::class, 'logout']);
        Route::get('me', [Api::class, 'me']);
        Route::post('me', [Api::class, 'updateMe']);
        Route::get('me/notifications', [Api::class, 'notifications']);
        Route::post('me/notifications/read', [Api::class, 'readNotifications']);
        Route::get('me/enrollments', [Api::class, 'enrollments']);
        Route::post('courses/{slug}/enroll', [Api::class, 'enroll'])->middleware('throttle:6,1');
        Route::get('me/enrollments/{enrollment}/learning', [Api::class, 'learning']);
        Route::get('lessons/{lesson}', [Api::class, 'lesson']);
        Route::post('lessons/{lesson}/complete', [Api::class, 'completeLesson']);
        Route::get('lessons/{lesson}/file', [Api::class, 'lessonFile'])->name('api.lessons.file');
        Route::get('me/attempts', [Api::class, 'myAttempts']);
        Route::get('me/orders', [Api::class, 'myOrders']);
    });
});
