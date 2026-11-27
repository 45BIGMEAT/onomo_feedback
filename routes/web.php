<?php

use App\Http\Controllers\GuestController;
use App\Http\Controllers\ManagementController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

// ---- Guests (no accounts) ---------------------------------------------------
Route::controller(GuestController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/table', 'table')->name('table');
    Route::post('/table', 'chooseTable')->middleware('throttle:15,1')->name('table.choose');
    Route::post('/language', 'language')->name('language');
    Route::get('/privacy', 'privacy')->name('privacy');
    Route::get('/welcome', 'welcome')->name('welcome');
    Route::get('/manager', 'manager')->name('manager');
    Route::get('/feedback', 'feedbackForm')->name('feedback');
    Route::post('/feedback', 'feedbackStore')->middleware('throttle:10,1')->name('feedback.store');
    Route::get('/assist', 'assistForm')->name('assist');
    Route::post('/assist', 'assistStore')->middleware('throttle:10,1')->name('assist.store');
    Route::get('/done', 'done')->name('done');
});

// ---- Management ----------------------------------------------------------------
Route::get('/management/login', [ManagementController::class, 'loginForm'])->name('login');
Route::post('/management/login', [ManagementController::class, 'login'])->middleware('throttle:5,1')->name('login.store');

Route::middleware('auth')->prefix('management')->name('manage.')->controller(ManagementController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::post('/logout', 'logout')->name('logout');
    Route::get('/feedback', 'feedbackIndex')->name('feedback');
    Route::get('/feedback/{feedback}', 'feedbackShow')->name('feedback.show');
    Route::get('/feedback/{feedback}/photo', 'photo')->name('feedback.photo');
    Route::patch('/feedback/{feedback}', 'feedbackStatus')->middleware('can:manage')->name('feedback.status');
    Route::get('/assistance', 'assistanceIndex')->name('assistance');
    Route::patch('/assistance/{assistance}', 'assistanceStatus')->name('assistance.status');

    Route::middleware('can:admin')->group(function () {
        Route::get('/settings', 'settingsForm')->name('settings');
        Route::put('/settings', 'settingsSave')->name('settings.save');
        Route::controller(StaffController::class)->prefix('staff')->name('staff.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{user}/edit', 'edit')->name('edit');
            Route::put('/{user}', 'update')->name('update');
        });
    });
});
