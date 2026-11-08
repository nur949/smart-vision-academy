<?php

use App\Http\Controllers\Site\JobPrepController;
use Illuminate\Support\Facades\Route;

// Job Assistant: recruitment exam preparation hub over the job papers of the question bank. Public; progress shows when signed in.
Route::prefix('job-assistant')->name('jobprep.')->controller(JobPrepController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('analysis/{slug}', 'analysis')->name('analysis')->where('slug', '[A-Za-z0-9_-]+');
});
