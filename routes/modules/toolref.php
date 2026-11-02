<?php

use App\Http\Controllers\Site\ClinicalToolController;
use App\Http\Controllers\Site\ToolReferenceController;
use App\Http\Controllers\Student\CarePlanController;
use App\Http\Controllers\Student\RotationDiaryController;
use Illuminate\Support\Facades\Route;

/*
| Study tools: reference charts (/tools/reference/...) and clinical practice
| templates (/tools/clinical/...). The calculators module owns tools/{slug};
| every route here has a fixed first segment after /tools, so none of them
| reach that catch-all as long as this file is registered first (see report).
*/
Route::get('tools/reference', [ToolReferenceController::class, 'index'])->name('tools.reference');
Route::get('tools/reference/drugs/{slug}', [ToolReferenceController::class, 'drug'])->name('tools.reference.drug')->where('slug', '[a-z0-9\-]+');
Route::get('tools/reference/{slug}', [ToolReferenceController::class, 'show'])->name('tools.reference.show')->whereIn('slug', array_keys(ToolReferenceController::PAGES));

Route::get('tools/clinical', [ClinicalToolController::class, 'index'])->name('tools.clinical');
Route::get('tools/clinical/osce/{slug}', [ClinicalToolController::class, 'osce'])->name('tools.clinical.osce')->where('slug', '[a-z0-9\-]+');
Route::get('tools/clinical/leaflets/{slug}', [ClinicalToolController::class, 'leaflet'])->name('tools.clinical.leaflet')->where('slug', '[a-z0-9\-]+');
Route::get('tools/clinical/{slug}', [ClinicalToolController::class, 'show'])->name('tools.clinical.show')->whereIn('slug', array_keys(ClinicalToolController::PAGES));

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('care-plans', [CarePlanController::class, 'index'])->name('careplans.index');
    Route::get('care-plans/create', [CarePlanController::class, 'create'])->name('careplans.create');
    Route::post('care-plans', [CarePlanController::class, 'store'])->name('careplans.store')->middleware('throttle:20,1');
    Route::get('care-plans/{plan}/edit', [CarePlanController::class, 'edit'])->name('careplans.edit')->whereNumber('plan');
    Route::put('care-plans/{plan}', [CarePlanController::class, 'update'])->name('careplans.update')->whereNumber('plan')->middleware('throttle:30,1');
    Route::delete('care-plans/{plan}', [CarePlanController::class, 'destroy'])->name('careplans.destroy')->whereNumber('plan')->middleware('throttle:20,1');

    Route::get('rotation-diary', [RotationDiaryController::class, 'index'])->name('diary.index');
    Route::post('rotation-diary', [RotationDiaryController::class, 'store'])->name('diary.store')->middleware('throttle:20,1');
    Route::get('rotation-diary/{entry}/edit', [RotationDiaryController::class, 'edit'])->name('diary.edit')->whereNumber('entry');
    Route::put('rotation-diary/{entry}', [RotationDiaryController::class, 'update'])->name('diary.update')->whereNumber('entry')->middleware('throttle:30,1');
    Route::delete('rotation-diary/{entry}', [RotationDiaryController::class, 'destroy'])->name('diary.destroy')->whereNumber('entry')->middleware('throttle:20,1');
});
