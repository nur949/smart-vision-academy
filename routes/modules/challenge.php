<?php

use App\Http\Controllers\Student\ChallengeController;
use Illuminate\Support\Facades\Route;

/*
| Challenges: 1 vs 1 MCQ battles between students. The server owns the question set,
| each player's clock and the scoring; see App\Services\Challenges.
*/
Route::prefix('challenge')->name('challenge.')->middleware(['auth', 'student'])->group(function () {
    $code = '[A-Z0-9]{10}';
    Route::get('/', [ChallengeController::class, 'index'])->name('index');
    Route::get('create', [ChallengeController::class, 'create'])->name('create');
    Route::post('/', [ChallengeController::class, 'store'])->name('store')->middleware('throttle:10,1,ch-store');
    Route::get('students', [ChallengeController::class, 'students'])->name('students')->middleware('throttle:30,1,ch-students');
    Route::get('join/{token}', [ChallengeController::class, 'join'])->name('join')->where('token', '[A-Za-z0-9]{40}')->middleware('throttle:20,1,ch-join');
    Route::get('{challenge}', [ChallengeController::class, 'show'])->name('show')->where('challenge', $code);
    Route::post('{challenge}/accept', [ChallengeController::class, 'accept'])->name('accept')->where('challenge', $code)->middleware('throttle:20,1,ch-accept');
    Route::post('{challenge}/decline', [ChallengeController::class, 'decline'])->name('decline')->where('challenge', $code)->middleware('throttle:20,1,ch-decline');
    Route::post('{challenge}/cancel', [ChallengeController::class, 'cancel'])->name('cancel')->where('challenge', $code)->middleware('throttle:20,1,ch-cancel');
    Route::post('{challenge}/start', [ChallengeController::class, 'start'])->name('start')->where('challenge', $code)->middleware('throttle:20,1,ch-start');
    Route::get('{challenge}/play', [ChallengeController::class, 'play'])->name('play')->where('challenge', $code);
    Route::post('{challenge}/answer', [ChallengeController::class, 'answer'])->name('answer')->where('challenge', $code)->middleware('throttle:120,1,ch-answer');
    Route::post('{challenge}/finish', [ChallengeController::class, 'finish'])->name('finish')->where('challenge', $code)->middleware('throttle:20,1,ch-finish');
});
