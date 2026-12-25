<?php

/*
 * Sign-in pages of the browser demo (see DemoAuthServiceProvider).
 */

use Illuminate\Support\Facades\Route;
use Workbench\App\Http\Controllers\Auth\PasswordResetController;
use Workbench\App\Http\Controllers\Auth\RegisterController;
use Workbench\App\Http\Controllers\Auth\SessionController;

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');
