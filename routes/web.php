<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\StudioController as Studio;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');
Route::pattern('batch', '[0-9]+');
Route::get('/', [Studio::class, 'library'])->name('library');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AccountController::class, 'loginForm'])->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:8,1');
    Route::get('/register', [AccountController::class, 'registerForm'])->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:6,1');
    Route::view('/forgot-password', 'auth.forgot')->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'sendReset'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/reset-password/{token}', [AccountController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'reset'])->middleware('throttle:8,1')->name('password.update');
});
Route::post('/logout', [AccountController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'can:studio'])->prefix('studio')->group(function () {
    Route::get('/', [Studio::class, 'index']);
    Route::view('/datasets/create', 'studio.create')->name('studio.datasets.create');
    Route::post('/datasets', [Studio::class, 'create']);
    Route::get('/datasets/{id}', [Studio::class, 'show'])->whereNumber('id');
    Route::post('/datasets/{id}/batches', [Studio::class, 'upload']);
    Route::get('/datasets/{id}/batches/{batch}', [Studio::class, 'review']);
    Route::post('/datasets/{id}/batches/{batch}/publish', [Studio::class, 'release']);
    Route::post('/datasets/{id}/charts', [Studio::class, 'publish']);
});
Route::get('/v/{slug}/{version?}', [Studio::class, 'visualisation'])->whereUuid('slug')->whereNumber('version')->name('visualisation');
