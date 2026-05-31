<?php

use App\Modules\Analytics\Http\Controllers\AnalyticsDashboardController;
use Illuminate\Support\Facades\Route;

Route::prefix('analytics')->name('analytics.')->middleware('module.access:analytics')->group(function (): void {
    Route::get('/', AnalyticsDashboardController::class)->middleware('permission:analytics.view')->name('index');
});
