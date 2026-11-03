<?php

use App\Http\Controllers\Admin\JobApplicationController;
use App\Http\Controllers\Site\JobController;
use Illuminate\Support\Facades\Route;

Route::prefix('jobs')->name('jobs.')->group(function () {
    Route::get('/', [JobController::class, 'index'])->name('index');
    Route::get('resources', [JobController::class, 'resources'])->name('resources');
    Route::get('resources/{slug}/preview', [JobController::class, 'resourcePreview'])->name('resources.preview');

    Route::middleware('auth')->group(function () {
        Route::get('saved', [JobController::class, 'saved'])->name('saved');
        Route::get('my-applications', [JobController::class, 'tracker'])->name('tracker');
        Route::put('saved/{save}', [JobController::class, 'updateSave'])->name('saves.update')->middleware('throttle:30,1');
        Route::post('{slug}/save', [JobController::class, 'toggleSave'])->name('save')->middleware('throttle:60,1');
        Route::get('{slug}/apply', [JobController::class, 'applyForm'])->name('apply');
        Route::post('{slug}/apply', [JobController::class, 'applySave'])->name('apply.save')->middleware('throttle:10,1');
        Route::get('{slug}/applied', [JobController::class, 'applied'])->name('applied');
        Route::get('application/{application}/cv', [JobController::class, 'myCv'])->name('application.cv');
    });

    Route::post('{slug}/report', [JobController::class, 'report'])->name('report')->middleware('throttle:6,1');
    Route::get('{slug}', [JobController::class, 'show'])->name('show');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff', 'perm:recruitment'])->group(function () {
    Route::get('job-applications', [JobApplicationController::class, 'index'])->name('job-applications.index');
    Route::get('job-applications/{application}', [JobApplicationController::class, 'show'])->name('job-applications.show');
    Route::put('job-applications/{application}', [JobApplicationController::class, 'update'])->name('job-applications.update');
    Route::get('job-applications/{application}/cv', [JobApplicationController::class, 'cv'])->name('job-applications.cv');
});
