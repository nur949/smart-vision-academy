<?php

use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

Route::get('course-finder', [Site\GuideController::class, 'finder'])->name('guide.finder');
Route::get('class-schedule', [Site\GuideController::class, 'schedule'])->name('guide.schedule');

Route::post('push/subscribe', [Site\PushController::class, 'subscribe'])->name('push.subscribe')->middleware('throttle:20,1');
Route::post('push/unsubscribe', [Site\PushController::class, 'unsubscribe'])->name('push.unsubscribe')->middleware('throttle:20,1');
Route::get('offline', [Site\PushController::class, 'offline'])->name('offline');
Route::get('syllabus', [Site\GuideController::class, 'syllabus'])->name('guide.syllabus');
