<?php

use App\Http\Controllers\Site\ToolController;
use App\Support\ClinicalTools;
use Illuminate\Support\Facades\Route;

Route::get('tools', [ToolController::class, 'index'])->name('tools.index');
// Only registered slugs match, so sibling routes such as tools/reference stay reachable.
Route::get('tools/{slug}', [ToolController::class, 'show'])->name('tools.show')->whereIn('slug', ClinicalTools::slugs());
