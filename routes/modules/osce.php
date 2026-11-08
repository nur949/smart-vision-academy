<?php

use App\Http\Controllers\Admin\OsceController as AdminOsceController;
use App\Http\Controllers\Site\OsceController;
use App\Http\Controllers\Site\OsceRunController;
use App\Http\Controllers\Student\OsceController as StudentOsceController;
use Illuminate\Support\Facades\Route;

/*
| OSCE: station circuits built from the skills checklists. Candidates run
| practice circuits themselves; staff examiners run examined circuits from
| the admin side. Timing and scoring live in App\Services\OsceRunner.
*/

$runRoutes = function () {
    Route::get('osce/run/{attempt:code}', [OsceRunController::class, 'show'])->name('osce.run')->where('attempt', '[A-Z0-9]{10}');
    Route::post('osce/run/{attempt:code}/begin', [OsceRunController::class, 'begin'])->name('osce.run.begin')->middleware('throttle:30,1');
    Route::post('osce/run/{attempt:code}/finish', [OsceRunController::class, 'finish'])->name('osce.run.finish')->middleware('throttle:30,1');
    Route::post('osce/run/{attempt:code}/draft', [OsceRunController::class, 'draft'])->name('osce.run.draft')->middleware('throttle:120,1');
    Route::post('osce/run/{attempt:code}/mark', [OsceRunController::class, 'mark'])->name('osce.run.mark')->middleware('throttle:30,1');
    Route::post('osce/run/{attempt:code}/end', [OsceRunController::class, 'end'])->name('osce.run.end')->middleware('throttle:10,1');
};

Route::get('osce', [OsceController::class, 'index'])->name('osce.index');
Route::get('osce/{slug}', [OsceController::class, 'show'])->name('osce.show')->where('slug', '[a-z0-9\-]+');

Route::middleware(['auth', 'student'])->group(function () use ($runRoutes) {
    Route::post('osce/{slug}/start', [OsceController::class, 'start'])->name('osce.start')->where('slug', '[a-z0-9\-]+')->middleware('throttle:10,1');
    $runRoutes();
});

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('osce-results', [StudentOsceController::class, 'results'])->name('osce.results');
    Route::get('osce-results/{attempt:code}', [StudentOsceController::class, 'result'])->name('osce.result')->where('attempt', '[A-Z0-9]{10}');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff', 'perm:exams'])->group(function () use ($runRoutes) {
    Route::get('osce/examine', [AdminOsceController::class, 'examine'])->name('osce.examine');
    Route::post('osce/examine', [AdminOsceController::class, 'start'])->name('osce.examine.start')->middleware('throttle:20,1');
    Route::get('osce/attempts/{attempt}', [AdminOsceController::class, 'attempt'])->name('osce.attempt')->whereNumber('attempt');
    $runRoutes();
});
