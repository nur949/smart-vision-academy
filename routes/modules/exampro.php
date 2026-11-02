<?php

use App\Http\Controllers\Admin\ExamPurchaseController;
use App\Http\Controllers\Site\ExamProController;
use App\Http\Controllers\Student\ExamProController as StudentExamProController;
use Illuminate\Support\Facades\Route;

/*
| Exam system, free and paid tiers. Paid access itself is enforced in
| Exam::accessError(), which ExamRunner::start() calls for web and API.
*/

Route::get('exam-system', [ExamProController::class, 'hub'])->name('exampro.hub');
Route::get('free-tests', [ExamProController::class, 'free'])->name('exampro.free');
Route::get('scholarship-test', [ExamProController::class, 'scholarship'])->name('exampro.scholarship');
Route::get('daily-mcq', [ExamProController::class, 'daily'])->name('exampro.daily');
Route::post('daily-mcq/check', [ExamProController::class, 'dailyCheck'])->name('exampro.daily.check')->middleware('throttle:60,1');
Route::get('exam-system/subscribe', [ExamProController::class, 'subscribe'])->name('exampro.subscribe');
Route::get('exam-system/packs/{slug}', [ExamProController::class, 'pack'])->name('exampro.pack');

Route::middleware('auth')->group(function () {
    Route::post('daily-mcq/alerts', [ExamProController::class, 'dailyAlerts'])->name('exampro.daily.alerts')->middleware('throttle:10,1');
    Route::post('exam-system/checkout', [ExamProController::class, 'checkout'])->name('exampro.checkout')->middleware('throttle:10,1');
    Route::get('exam-system/pay/{purchase}', [ExamProController::class, 'pay'])->name('exampro.pay')->middleware('throttle:10,1');
});

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('test-packs', [StudentExamProController::class, 'packs'])->name('exampro.packs');
    Route::get('exam-analytics/{attempt}', [StudentExamProController::class, 'analytics'])->name('exampro.analytics');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::middleware('perm:payments')->group(function () {
        Route::get('exam-purchases', [ExamPurchaseController::class, 'index'])->name('exampro.purchases');
        Route::post('exam-purchases/{purchase}', [ExamPurchaseController::class, 'verify'])->name('exampro.purchases.verify')->middleware('throttle:60,1');
    });
});
