<?php

use App\Http\Controllers\Site\TeacherController;
use Illuminate\Support\Facades\Route;

Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
Route::get('teachers/{slug}', [TeacherController::class, 'show'])->name('teachers.show')->where('slug', '[a-z0-9\-]+');
