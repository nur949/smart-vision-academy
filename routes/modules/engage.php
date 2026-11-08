<?php

use App\Http\Controllers\Site\EngageController;
use App\Http\Controllers\Student\EngageController as StudentEngageController;
use Illuminate\Support\Facades\Route;

/*
| Engagement: badges, course certificates, daily question, weekly leaderboard,
| study streak and lesson notes.
*/
Route::get('leaderboard', [EngageController::class, 'leaderboard'])->name('engage.leaderboard')->middleware('throttle:60,1');
Route::post('daily-question/answer', [EngageController::class, 'answer'])->name('engage.daily.answer')->middleware('throttle:10,1');

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('achievements', [StudentEngageController::class, 'achievements'])->name('achievements');
    Route::get('achievements/certificates/{certificate}', [StudentEngageController::class, 'certificate'])->name('course-certificate');
    Route::get('streak', [StudentEngageController::class, 'streak'])->name('streak');
    Route::get('league', [StudentEngageController::class, 'league'])->name('league');
    Route::get('notes', [StudentEngageController::class, 'notes'])->name('notes');
    Route::get('notes/print', [StudentEngageController::class, 'notes'])->name('notes.print');
    Route::post('lessons/{lesson}/notes', [StudentEngageController::class, 'storeNote'])->name('notes.store')->middleware('throttle:30,1');
    Route::delete('notes/{note}', [StudentEngageController::class, 'destroyNote'])->name('notes.destroy')->middleware('throttle:30,1');
});
