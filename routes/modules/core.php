<?php

use App\Modules\Core\Http\Controllers\HealthCheckController;
use App\Modules\Core\Http\Controllers\SystemObservabilityController;
use Illuminate\Support\Facades\Route;

// Core routes expose infrastructure endpoints shared by the whole platform, such as health checks.
Route::get('health', HealthCheckController::class)->name('health');

Route::middleware(['auth', 'active', 'panel.access', 'throttle:system-observability'])
    ->prefix('system')
    ->name('system.')
    ->group(function (): void {
        Route::get('health', [SystemObservabilityController::class, 'health'])->name('health');
        Route::get('metrics', [SystemObservabilityController::class, 'metrics'])->name('metrics');
    });
