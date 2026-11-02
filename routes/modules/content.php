<?php

use App\Http\Controllers\Site\Content;
use Illuminate\Support\Facades\Route;

Route::prefix('blog')->name('blog.')->group(function () {
    Route::get('/', [Content\BlogController::class, 'index'])->name('index');
    Route::get('{slug}', [Content\BlogController::class, 'show'])->where('slug', '[A-Za-z0-9\-]+')->name('show');
});

Route::get('exam-calendar', [Content\ExamCalendarController::class, 'index'])->name('examcal.index');
Route::get('exam-calendar/{event}.ics', [Content\ExamCalendarController::class, 'ics'])->whereNumber('event')->name('examcal.ics')->middleware('throttle:60,1');

Route::get('govt-notices', [Content\GovNoticeController::class, 'index'])->name('govnotice.index');

Route::get('nurse-salary', [Content\SalaryController::class, 'index'])->name('salary.index');

Route::prefix('abroad')->name('abroad.')->group(function () {
    Route::get('/', [Content\AbroadController::class, 'index'])->name('index');
    Route::get('{slug}', [Content\AbroadController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('show');
});

Route::get('branches', [Content\BranchController::class, 'index'])->name('branch.index');
Route::get('branches/{slug}', [Content\BranchController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('branch.show');
