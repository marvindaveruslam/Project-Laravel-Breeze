<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    // Registrasi Admin/Operator (bawaan Breeze)
    Route::get('register', [RegisteredUserController::class, 'create'])
       ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    // Registrasi Khusus Guru (BARU)
    Route::get('register-guru', [RegisteredUserController::class, 'createGuru'])
        ->name('register.guru');
    Route::post('register-guru', [RegisteredUserController::class, 'storeGuru']);

    // Login Admin/Operator
    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Login terpisah untuk Walikelas dan Guru Mapel
    Route::get('login/walikelas', [AuthenticatedSessionController::class, 'create'])
        ->defaults('portal', 'walikelas')->name('login.walikelas');
    Route::post('login/walikelas', [AuthenticatedSessionController::class, 'store'])
        ->defaults('portal', 'walikelas');

    Route::get('login/guru', [AuthenticatedSessionController::class, 'create'])
        ->defaults('portal', 'guru')->name('login.guru');
    Route::post('login/guru', [AuthenticatedSessionController::class, 'store'])
        ->defaults('portal', 'guru');

    // Lupa Password
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)
        ->name('verification.notice');

    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');

    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])
        ->name('password.confirm');

    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');
});