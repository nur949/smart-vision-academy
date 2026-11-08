<?php

use App\Http\Controllers\Site\BusinessController;
use App\Http\Controllers\Student\AccountController;
use App\Http\Controllers\Student\FavouriteController;
use Illuminate\Support\Facades\Route;

/*
| Student account: favourites, one settings page and the business (partner) account request.
*/
// Each throttle has its own prefix: the default key is per user, shared by every route.
$favouriteTypes = implode('|', array_keys(\App\Models\Favourite::TYPES));

Route::middleware(['auth', 'student'])->group(function () use ($favouriteTypes) {
    // A signed-out visitor who taps the heart lands here after logging in and is sent back to the item.
    Route::get('favourites/{type}/{id}', [FavouriteController::class, 'go'])->where(['type' => $favouriteTypes, 'id' => '[0-9]+'])->name('favourites.go');
    Route::post('favourites/{type}/{id}', [FavouriteController::class, 'toggle'])->where(['type' => $favouriteTypes, 'id' => '[0-9]+'])->name('favourites.toggle')->middleware('throttle:60,1,favourite');
});

Route::prefix('my')->name('student.')->middleware(['auth', 'student'])->group(function () {
    Route::get('favourites', [FavouriteController::class, 'index'])->name('favourites');
    Route::delete('favourites/{favourite}', [FavouriteController::class, 'destroy'])->name('favourites.destroy')->middleware('throttle:60,1,favourite');
    Route::get('settings', [AccountController::class, 'settings'])->name('settings');
    Route::put('settings/password', [AccountController::class, 'password'])->name('settings.password')->middleware('throttle:6,1,password-change');
});

Route::get('business-account', [BusinessController::class, 'show'])->name('business.apply');
Route::post('business-account', [BusinessController::class, 'store'])->name('business.apply.store')->middleware(['auth', 'student', 'throttle:5,10,business-apply']);
// Visitors log in first and come back to the form.
Route::get('business-account/sign-in', fn () => redirect()->to(route('business.apply').'#apply'))->name('business.apply.login')->middleware('auth');
