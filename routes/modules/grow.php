<?php

use App\Http\Controllers\Admin\GrowController as AdminGrow;
use App\Http\Controllers\Site\GrowController;
use App\Http\Controllers\Student\GrowController as StudentGrow;
use Illuminate\Support\Facades\Route;

/*
| Growth: lead magnets, social proof, referrals, group discount, installments,
| abandoned cart recovery. Popups and the WhatsApp prompt are view partials.
*/
Route::prefix('grow')->name('grow.')->group(function () {
    Route::post('lead', [GrowController::class, 'lead'])->name('leads.store')->middleware('throttle:5,1,grow-lead');
    Route::get('download/{magnet}/{lead}', [GrowController::class, 'download'])->name('magnets.download')
        ->whereNumber('magnet')->whereNumber('lead')->middleware(['signed', 'throttle:20,1,grow-dl']);
    Route::get('proof', [GrowController::class, 'proof'])->name('proof')->middleware('throttle:60,1,grow-proof');
    Route::post('cart/contact', [GrowController::class, 'cartContact'])->name('cart.contact')->middleware('throttle:10,1,grow-cart');
    Route::get('cart/restore/{cart}', [GrowController::class, 'cartRestore'])->name('cart.restore')->whereNumber('cart')->middleware(['signed', 'throttle:20,1,grow-cart']);

    Route::middleware('auth')->group(function () {
        Route::post('quote', [GrowController::class, 'quote'])->name('quote')->middleware('throttle:40,1,grow-quote');
        Route::post('group', [GrowController::class, 'group'])->name('groups.store')->middleware('throttle:5,1,grow-group');
    });
});

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('rewards', [StudentGrow::class, 'index'])->name('grow.index');
    Route::get('installments/{installment}/pay', [StudentGrow::class, 'payOnline'])->name('grow.installments.pay')->whereNumber('installment')->middleware('throttle:10,1,grow-pay');
    Route::post('installments/{installment}/pay', [StudentGrow::class, 'submit'])->name('grow.installments.submit')->whereNumber('installment')->middleware('throttle:6,1,grow-pay');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::middleware('perm:enrollments')->group(function () {
        Route::get('growth/installments', [AdminGrow::class, 'installments'])->name('grow.installments');
        Route::post('growth/installments/{installment}', [AdminGrow::class, 'decide'])->name('grow.installments.decide')->whereNumber('installment')->middleware('throttle:60,1');
    });
});
