<?php

use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalAuthController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalContactController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalDashboardController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalDocumentController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalInsuranceController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalInvitationController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalNotificationController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalPreferenceController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalProfileController;
use App\Modules\Clinical\Http\Controllers\PatientPortal\PatientPortalTimelineController;
use Illuminate\Support\Facades\Route;

Route::prefix('portal')->name('patient-portal.')->group(function (): void {
    Route::middleware('guest:patient')->group(function (): void {
        Route::get('/login', [PatientPortalAuthController::class, 'login'])->name('login');
        Route::post('/login', [PatientPortalAuthController::class, 'authenticate'])->middleware('throttle:6,1')->name('login.store');
        Route::get('/invite/{token}', [PatientPortalInvitationController::class, 'show'])->name('invite.show');
        Route::post('/invite/{token}/accept', [PatientPortalInvitationController::class, 'accept'])->middleware('throttle:6,1')->name('invite.accept');
        Route::get('/forgot-password', [PatientPortalAuthController::class, 'forgotPassword'])->name('password.request');
        Route::post('/forgot-password', [PatientPortalAuthController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('password.email');
        Route::get('/reset-password/{token}', [PatientPortalAuthController::class, 'resetPassword'])->name('password.reset');
        Route::post('/reset-password', [PatientPortalAuthController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
    });

    Route::middleware(['auth:patient', 'patient.active'])->group(function (): void {
        Route::post('/logout', [PatientPortalAuthController::class, 'logout'])->name('logout');
        Route::get('/', PatientPortalDashboardController::class)->name('dashboard');
        Route::get('/profile', [PatientPortalProfileController::class, 'show'])->name('profile');
        Route::put('/profile', [PatientPortalProfileController::class, 'update'])->name('profile.update');
        Route::get('/documents', [PatientPortalDocumentController::class, 'index'])->name('documents.index');
        Route::get('/documents/{document}', [PatientPortalDocumentController::class, 'show'])->name('documents.show')->whereNumber('document');
        Route::get('/documents/{document}/download', [PatientPortalDocumentController::class, 'download'])->name('documents.download')->whereNumber('document');
        Route::get('/insurance', [PatientPortalInsuranceController::class, 'index'])->name('insurance.index');
        Route::get('/timeline', [PatientPortalTimelineController::class, 'index'])->name('timeline.index');
        Route::get('/contacts', [PatientPortalContactController::class, 'index'])->name('contacts.index');
        Route::get('/notifications', [PatientPortalNotificationController::class, 'index'])->name('notifications.index');
        Route::get('/preferences', [PatientPortalPreferenceController::class, 'index'])->name('preferences.index');
        Route::put('/preferences', [PatientPortalPreferenceController::class, 'update'])->name('preferences.update');
    });
});
