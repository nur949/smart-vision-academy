<?php

use App\Http\Controllers\Site\ToolStudyController;
use App\Http\Controllers\Student\StudyToolsController;
use Illuminate\Support\Facades\Route;

// Study tools. Every page sits at /tools/study or deeper, so it never meets the one-segment tools/{slug} calculators.
Route::prefix('tools/study')->name('tools.study')->controller(ToolStudyController::class)->group(function () {
    Route::get('/', 'index');
    Route::get('flashcards', 'flashcards')->name('.flashcards');
    Route::get('flashcards/{slug}', 'deck')->name('.deck')->where('slug', '[a-z0-9\-]+');
    Route::get('mcq-generator', 'mcq')->name('.mcq');
    Route::get('mnemonics', 'mnemonics')->name('.mnemonics');
    Route::get('anatomy-3d', 'anatomy')->name('.anatomy');
    Route::get('pharmacology', 'notes')->name('.pharmacology')->defaults('kind', 'pharmacology');
    Route::get('microbiology', 'notes')->name('.microbiology')->defaults('kind', 'microbiology');
    Route::get('pathophysiology', 'notes')->name('.pathophysiology')->defaults('kind', 'pathophysiology');
    Route::get('planner', 'planner')->name('.planner');
    Route::get('pomodoro', 'pomodoro')->name('.pomodoro');
});

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->controller(StudyToolsController::class)->group(function () {
    Route::get('flashcards', 'flashcards')->name('flashcards');
    Route::post('flashcards/cards/{card}/review', 'review')->name('flashcards.review')->middleware('throttle:120,1');
    Route::get('planner', 'planner')->name('planner');
    Route::post('planner', 'storePlan')->name('planner.store')->middleware('throttle:30,1');
    Route::patch('planner/{plan}', 'togglePlan')->name('planner.toggle')->middleware('throttle:60,1');
    Route::delete('planner/{plan}', 'destroyPlan')->name('planner.destroy')->middleware('throttle:30,1');
});
