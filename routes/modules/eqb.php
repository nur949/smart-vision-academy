<?php

use App\Http\Controllers\Student\EqbController;
use Illuminate\Support\Facades\Route;

// E-Question Builder: question basket, paper builder, My papers and the print page.
Route::prefix('my')->name('student.eqb.')->middleware(['auth', 'student'])->controller(EqbController::class)->group(function () {
    Route::get('question-builder', 'index')->name('index');
    Route::get('question-builder/basket', 'basket')->name('basket');
    Route::post('question-builder/basket/many', 'addMany')->name('basket.many')->middleware('throttle:30,1');
    Route::post('question-builder/basket/{question}', 'toggle')->name('basket.toggle')->whereNumber('question')->middleware('throttle:120,1');
    Route::delete('question-builder/basket', 'clear')->name('basket.clear')->middleware('throttle:20,1');
    Route::post('question-papers', 'store')->name('store')->middleware('throttle:20,1');
    Route::get('question-papers', 'papers')->name('papers');
    Route::get('question-papers/{paper}/edit', 'edit')->name('edit')->whereNumber('paper');
    Route::put('question-papers/{paper}', 'update')->name('update')->whereNumber('paper')->middleware('throttle:30,1');
    Route::post('question-papers/{paper}/duplicate', 'duplicate')->name('duplicate')->whereNumber('paper')->middleware('throttle:20,1');
    Route::post('question-papers/{paper}/basket', 'toBasket')->name('to-basket')->whereNumber('paper')->middleware('throttle:20,1');
    Route::delete('question-papers/{paper}', 'destroy')->name('destroy')->whereNumber('paper')->middleware('throttle:30,1');
    Route::get('question-papers/{paper}/print', 'print')->name('print')->whereNumber('paper');
});
