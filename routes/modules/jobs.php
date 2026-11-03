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

// Employer portal: registration and verified company pages are public, the rest needs an employer account.
Route::get('employers', [\App\Http\Controllers\Site\EmployerController::class, 'index'])->name('employers.index');
Route::get('employers/{slug}', [\App\Http\Controllers\Site\EmployerController::class, 'show'])->name('employers.show');
Route::prefix('employer')->name('employer.')->group(function () {
    Route::get('register', [\App\Http\Controllers\Site\EmployerController::class, 'registerForm'])->name('register');
    Route::post('register', [\App\Http\Controllers\Site\EmployerController::class, 'register'])->name('register.store')->middleware('throttle:5,1');

    Route::middleware(['auth', \App\Http\Middleware\EnsureEmployer::class])->group(function () {
        Route::get('/', [\App\Http\Controllers\Site\EmployerController::class, 'dashboard'])->name('dashboard');
        Route::get('profile', [\App\Http\Controllers\Site\EmployerController::class, 'profile'])->name('profile');
        Route::put('profile', [\App\Http\Controllers\Site\EmployerController::class, 'updateProfile'])->name('profile.update')->middleware('throttle:20,1');
        Route::get('jobs', [\App\Http\Controllers\Site\EmployerController::class, 'jobs'])->name('jobs');
        Route::get('jobs/new', [\App\Http\Controllers\Site\EmployerController::class, 'createJob'])->name('jobs.create');
        Route::post('jobs', [\App\Http\Controllers\Site\EmployerController::class, 'storeJob'])->name('jobs.store')->middleware('throttle:20,1');
        Route::get('jobs/{job}/edit', [\App\Http\Controllers\Site\EmployerController::class, 'editJob'])->name('jobs.edit');
        Route::put('jobs/{job}', [\App\Http\Controllers\Site\EmployerController::class, 'updateJob'])->name('jobs.update')->middleware('throttle:30,1');
        Route::post('jobs/{job}/close', [\App\Http\Controllers\Site\EmployerController::class, 'closeJob'])->name('jobs.close');
        Route::get('jobs/{job}/applicants', [\App\Http\Controllers\Site\EmployerController::class, 'applicants'])->name('jobs.applicants');
        Route::put('applicants/{application}', [\App\Http\Controllers\Site\EmployerController::class, 'updateApplicant'])->name('applicants.update')->middleware('throttle:60,1');
        Route::get('applicants/{application}/cv', [\App\Http\Controllers\Site\EmployerController::class, 'applicantCv'])->name('applicants.cv');
        Route::get('packages', [\App\Http\Controllers\Site\EmployerController::class, 'packages'])->name('packages');
        Route::post('packages', [\App\Http\Controllers\Site\EmployerController::class, 'buy'])->name('packages.buy')->middleware('throttle:6,1');
    });
});
