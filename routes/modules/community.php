<?php

use App\Http\Controllers\Admin\LessonChatController as AdminLessonChat;
use App\Http\Controllers\Community;
use Illuminate\Support\Facades\Route;

/*
| Community: hub, doubt forum, alumni network, webinars, study buddy, class chat.
*/
Route::get('community', [Community\HubController::class, 'index'])->name('community.index');

Route::prefix('forum')->name('forum.')->group(function () {
    Route::get('/', [Community\ForumController::class, 'index'])->name('index');
    Route::middleware('auth')->group(function () {
        Route::get('ask', [Community\ForumController::class, 'create'])->name('create');
        Route::post('ask', [Community\ForumController::class, 'store'])->name('store')->middleware('throttle:5,1,cm-forum-store');
        Route::post('vote/{type}/{id}', [Community\ForumController::class, 'vote'])->name('vote')
            ->whereIn('type', ['question', 'answer'])->whereNumber('id')->middleware('throttle:60,1,cm-forum-vote');
        Route::post('{slug}/answer', [Community\ForumController::class, 'answer'])->name('answer')->middleware('throttle:8,1,cm-forum-answer');
        Route::post('{slug}/accept/{answer}', [Community\ForumController::class, 'accept'])->name('accept')->whereNumber('answer')->middleware('throttle:20,1,cm-forum-accept');
        Route::post('{slug}/report', [Community\ForumController::class, 'report'])->name('report')->middleware('throttle:10,1,cm-forum-report');
    });
    Route::get('{slug}', [Community\ForumController::class, 'show'])->name('show')->where('slug', '[a-z0-9\-]+');
});

Route::get('alumni', [Community\AlumniController::class, 'index'])->name('alumni.index');
Route::post('alumni', [Community\AlumniController::class, 'submit'])->name('alumni.submit')->middleware('throttle:4,1,cm-alumni-submit');

Route::get('webinars', [Community\WebinarController::class, 'index'])->name('webinars.index');
Route::get('webinars/{slug}', [Community\WebinarController::class, 'show'])->name('webinars.show');
Route::post('webinars/{slug}/register', [Community\WebinarController::class, 'register'])->name('webinars.register')->middleware('throttle:6,1,cm-webinars-register');

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('study-buddy', [Community\StudyBuddyController::class, 'index'])->name('buddy');
    Route::post('study-buddy', [Community\StudyBuddyController::class, 'save'])->name('buddy.save')->middleware('throttle:10,1,cm-buddy-save');
    Route::post('study-buddy/request/{buddy}', [Community\StudyBuddyController::class, 'send'])->name('buddy.request')->middleware('throttle:10,1,cm-buddy-request');
    Route::post('study-buddy/requests/{buddyRequest}/respond', [Community\StudyBuddyController::class, 'respond'])->name('buddy.respond')->middleware('throttle:20,1,cm-buddy-respond');
    Route::post('study-buddy/requests/{buddyRequest}/cancel', [Community\StudyBuddyController::class, 'cancel'])->name('buddy.cancel')->middleware('throttle:20,1,cm-buddy-cancel');

    Route::get('lessons/{lesson}/chat', [Community\LessonChatController::class, 'index'])->name('lessons.chat')->middleware('throttle:30,1,cm-lessons-chat');
    Route::post('lessons/{lesson}/chat', [Community\LessonChatController::class, 'store'])->name('lessons.chat.post')->middleware('throttle:12,1,cm-lessons-chat-post');
});

Route::prefix(config('app.admin_path'))->name('admin.')->middleware(['auth', 'staff'])->group(function () {
    Route::middleware('perm:lms')->prefix('community/class-chat')->name('community.chat.')->group(function () {
        Route::get('/', [AdminLessonChat::class, 'index'])->name('index');
        Route::get('{lesson}', [AdminLessonChat::class, 'form'])->name('form')->whereNumber('lesson');
        Route::post('{lesson}', [AdminLessonChat::class, 'import'])->name('import')->whereNumber('lesson')->middleware('throttle:10,1,cm-import');
        Route::post('{lesson}/messages/{message}/hide', [AdminLessonChat::class, 'hide'])->name('hide')->whereNumber(['lesson', 'message']);
        Route::post('{lesson}/clear', [AdminLessonChat::class, 'clear'])->name('clear')->whereNumber('lesson');
    });
});
