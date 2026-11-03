<?php

use App\Http\Controllers\Admin\ContentApprovalController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Teach;
use App\Http\Middleware\EnsureTeacher;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Teacher panel (/teach): instructors manage their own courses and students.
|--------------------------------------------------------------------------
| EnsureTeacher runs first so a signed-out visitor lands on the staff login.
*/
Route::prefix('teach')->name('teach.')->middleware([EnsureTeacher::class, 'auth'])->group(function () {
    Route::get('/', [Teach\PanelController::class, 'dashboard'])->name('dashboard');
    Route::get('payouts', [Teach\PanelController::class, 'payouts'])->name('payouts');
    Route::get('profile', [Teach\ProfileController::class, 'edit'])->name('profile');
    Route::put('profile', [Teach\ProfileController::class, 'update'])->name('profile.update')->middleware('throttle:10,1');

    Route::get('courses', [Teach\CourseController::class, 'index'])->name('courses.index');
    Route::get('courses/{course}', [Teach\CourseController::class, 'show'])->name('courses.show');
    Route::post('courses/{course}/modules', [Teach\CourseController::class, 'storeModule'])->name('modules.store')->middleware('throttle:20,1');
    Route::get('courses/{course}/lessons/create', [Teach\CourseController::class, 'create'])->name('lessons.create');
    Route::post('courses/{course}/lessons', [Teach\CourseController::class, 'store'])->name('lessons.store')->middleware('throttle:20,1');
    Route::get('lessons/{lesson}/edit', [Teach\CourseController::class, 'edit'])->name('lessons.edit');
    Route::put('lessons/{lesson}', [Teach\CourseController::class, 'update'])->name('lessons.update')->middleware('throttle:30,1');
    Route::get('lessons/{lesson}/file', [Teach\CourseController::class, 'file'])->name('lessons.file');
    Route::get('lessons/{lesson}/recording', [Teach\CourseController::class, 'recording'])->name('lessons.recording');
    Route::post('lessons/{lesson}/recording', [Teach\CourseController::class, 'saveRecording'])->name('lessons.recording.save')->middleware('throttle:20,1');
    Route::post('lessons/{lesson}/materials', [Teach\CourseController::class, 'storeMaterial'])->name('materials.store')->middleware('throttle:20,1');
    Route::delete('materials/{material}', [Teach\CourseController::class, 'destroyMaterial'])->name('materials.destroy')->middleware('throttle:20,1');
    Route::get('materials/{material}', [Teach\CourseController::class, 'material'])->name('materials.show');

    Route::get('live', [Teach\CourseController::class, 'live'])->name('live');
    Route::post('live', [Teach\CourseController::class, 'schedule'])->name('live.store')->middleware('throttle:20,1');
    Route::post('live/{lesson}/notify', [Teach\CourseController::class, 'notify'])->name('live.notify')->middleware('throttle:6,1');

    Route::get('questions', [Teach\ExamController::class, 'questions'])->name('questions.index');
    Route::get('questions/create', [Teach\ExamController::class, 'createQuestion'])->name('questions.create');
    Route::post('questions', [Teach\ExamController::class, 'storeQuestion'])->name('questions.store')->middleware('throttle:40,1');
    Route::get('questions/{question}/edit', [Teach\ExamController::class, 'editQuestion'])->name('questions.edit');
    Route::put('questions/{question}', [Teach\ExamController::class, 'updateQuestion'])->name('questions.update')->middleware('throttle:40,1');

    Route::get('exams', [Teach\ExamController::class, 'index'])->name('exams.index');
    Route::get('exams/create', [Teach\ExamController::class, 'create'])->name('exams.create');
    Route::post('exams', [Teach\ExamController::class, 'store'])->name('exams.store')->middleware('throttle:20,1');
    Route::get('exams/{exam}/edit', [Teach\ExamController::class, 'edit'])->name('exams.edit');
    Route::put('exams/{exam}', [Teach\ExamController::class, 'update'])->name('exams.update')->middleware('throttle:20,1');
    Route::get('exams/{exam}/questions', [Teach\ExamController::class, 'examQuestions'])->name('exams.questions');
    Route::post('exams/{exam}/questions', [Teach\ExamController::class, 'attach'])->name('exams.attach')->middleware('throttle:30,1');
    Route::post('exams/{exam}/questions/remove', [Teach\ExamController::class, 'detach'])->name('exams.detach')->middleware('throttle:30,1');

    Route::get('students', [Teach\StudentController::class, 'progress'])->name('students');
    Route::get('doubts', [Teach\StudentController::class, 'doubts'])->name('doubts');
    Route::post('doubts/{discussion}', [Teach\StudentController::class, 'reply'])->name('doubts.reply')->middleware('throttle:20,1');
    Route::get('announcements', [Teach\StudentController::class, 'announcements'])->name('announcements');
    Route::post('announcements', [Teach\StudentController::class, 'storeAnnouncement'])->name('announcements.store')->middleware('throttle:10,1');
    Route::delete('announcements/{announcement}', [Teach\StudentController::class, 'destroyAnnouncement'])->name('announcements.destroy')->middleware('throttle:10,1');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::middleware('perm:users')->group(function () {
        Route::get('teachers', [TeacherController::class, 'index'])->name('teachers.index');
        Route::get('teachers/invite', [TeacherController::class, 'create'])->name('teachers.create');
        Route::post('teachers', [TeacherController::class, 'store'])->name('teachers.store')->middleware('throttle:10,1');
        Route::post('teachers/{user}/invite', [TeacherController::class, 'resend'])->name('teachers.resend')->middleware('throttle:6,1');
    });
    Route::get('teacher-analytics', [TeacherController::class, 'analytics'])->name('teachers.analytics')->middleware('perm:reports');

    Route::middleware('perm:lms')->group(function () {
        Route::get('content-approvals', [ContentApprovalController::class, 'index'])->name('approvals.index');
        Route::get('content-approvals/{type}/{id}/file', [ContentApprovalController::class, 'file'])->name('approvals.file')->whereIn('type', ['lesson', 'material'])->whereNumber('id');
        Route::post('content-approvals/{type}/{id}', [ContentApprovalController::class, 'review'])->name('approvals.review')->whereIn('type', ['lesson', 'material', 'question'])->whereNumber('id')->middleware('throttle:60,1');
    });
});
