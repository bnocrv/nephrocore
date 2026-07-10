<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Modules\Core\Http\Controllers\DashboardController as CoreDashboardController;
use App\Modules\Core\Http\Controllers\GlobalSearchController;
use App\Modules\Core\Http\Controllers\NotificationController;
use App\Modules\Core\Http\Controllers\NotificationPreferenceController;
use App\Modules\Dialysis\Http\Controllers\MachineTelemetryIngestController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';
require __DIR__.'/modules/core.php';
require __DIR__.'/patient-portal.php';

Route::post('/integrations/tdms/measurements', MachineTelemetryIngestController::class)
    ->middleware('throttle:tdms-ingest')
    ->name('integrations.tdms.measurements.store');

Route::middleware(['auth', 'active', 'panel.access', 'force.password.change', 'password.recent', 'unit.context'])->group(function () {
    Route::get('/', CoreDashboardController::class)->name('home');
    Route::get('/search', GlobalSearchController::class)->name('search');
    Route::get('/demo-guide', fn () => view('pages.demo-guide'))
        ->middleware('permission:dashboard.view')
        ->name('demo-guide');

    Route::get('/ui-preview', function () {
        return view('pages.ui-preview');
    })->name('ui-preview');

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->middleware('permission:profile.update')
        ->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])
        ->middleware('permission:profile.update')
        ->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
        ->middleware('permission:profile.update')
        ->name('profile.password.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('permission:profile.update')
        ->name('profile.avatar.update');
    Route::get('/profile/notifications', [NotificationPreferenceController::class, 'edit'])
        ->middleware('permission:notifications.preferences.update')
        ->name('profile.notifications.edit');
    Route::put('/profile/notifications', [NotificationPreferenceController::class, 'update'])
        ->middleware('permission:notifications.preferences.update')
        ->name('profile.notifications.update');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('permission:notifications.view')
        ->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])
        ->middleware('permission:notifications.view')
        ->name('notifications.show');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])
        ->middleware('permission:notifications.view')
        ->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])
        ->middleware('permission:notifications.view')
        ->name('notifications.read-all');

    Route::prefix('administration')->name('administration.')->group(function () {
        require __DIR__.'/modules/administration.php';
    });

    Route::prefix('compliance')->name('compliance.')->middleware('module.access:compliance')->group(function () {
        require __DIR__.'/modules/compliance.php';
    });

    Route::prefix('clinical')->name('clinical.')->middleware('module.access:clinical')->group(function () {
        require __DIR__.'/modules/clinical.php';
    });

    Route::prefix('billing')->name('billing.')->middleware('module.access:billing')->group(function () {
        require __DIR__.'/modules/billing.php';
    });

    require __DIR__.'/modules/dialysis.php';
    require __DIR__.'/modules/scheduling.php';
    require __DIR__.'/modules/operations.php';
    require __DIR__.'/modules/analytics.php';
    require __DIR__.'/modules/inventory.php';
    require __DIR__.'/modules/consumption.php';
    require __DIR__.'/modules/financial.php';
    require __DIR__.'/modules/sus.php';
    require __DIR__.'/modules/insurance-billing.php';
    require __DIR__.'/modules/purchases.php';
    require __DIR__.'/modules/pharmacy.php';
    require __DIR__.'/modules/clinical-protocols.php';
    require __DIR__.'/modules/nursing-sae.php';
});

Route::middleware(['auth', 'active', 'panel.access', 'force.password.change', 'password.recent'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        require __DIR__.'/modules/security.php';
        require __DIR__.'/modules/base.php';
        require __DIR__.'/modules/clinical.php';
        require __DIR__.'/modules/dialysis.php';
        require __DIR__.'/modules/billing.php';
        require __DIR__.'/modules/inventory.php';
        require __DIR__.'/modules/consumption.php';
        require __DIR__.'/modules/finance.php';
        require __DIR__.'/modules/analytics.php';
        require __DIR__.'/modules/reports.php';
    });
