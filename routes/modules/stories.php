<?php

use App\Http\Controllers\Site\StoryController;
use Illuminate\Support\Facades\Route;

Route::get('success-stories', [StoryController::class, 'index'])->name('stories.index');
Route::get('success', [StoryController::class, 'success'])->name('stories.success');
Route::get('success/timeline', [StoryController::class, 'timeline'])->name('stories.timeline');
Route::get('results', [StoryController::class, 'results'])->name('stories.results');

Route::middleware(['auth', 'student'])->group(function () {
    Route::get('success/share', [StoryController::class, 'shareForm'])->name('stories.share');
    Route::post('success/share', [StoryController::class, 'share'])->name('stories.share.store')->middleware('throttle:5,1');
    Route::get('success-stories/video', [StoryController::class, 'videoForm'])->name('stories.video');
    Route::post('success-stories/video', [StoryController::class, 'storeVideo'])->name('stories.video.store')->middleware('throttle:3,1');
});
