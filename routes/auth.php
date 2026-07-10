<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Authentication routes for session login, password recovery, logout, and mandatory password rotation.
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('confirm-password', fn () => view('auth.confirm-password'))->name('password.confirm');
    Route::post('confirm-password', function (Request $request) {
        $request->validate(['password' => ['required', 'current_password']]);
        $request->session()->put('auth.password_confirmed_at', time());

        return redirect()->intended(route('home'));
    })->middleware('throttle:6,1')->name('password.confirm.store');

    Route::get('verify-email', fn () => view('auth.verify-email'))->name('verification.notice');
    Route::post('email/verification-notification', fn () => back()->with('status', 'Solicitação de verificação registrada.'))->name('verification.send');
    Route::get('force-password-change', [ForcePasswordChangeController::class, 'edit'])->name('password.force.edit');
    Route::put('force-password-change', [ForcePasswordChangeController::class, 'update'])->name('password.force.update');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');
