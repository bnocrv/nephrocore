<?php

use App\Http\Controllers\Admin\Reports\ReportController;
use Illuminate\Support\Facades\Route;

// Reports routes keep existing report screens while Analytics evolves as the broader indicators and BI module.
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('administrative', [ReportController::class, 'administrative'])->name('administrative');
    Route::get('clinical', [ReportController::class, 'clinical'])->name('clinical');
    Route::get('financial', [ReportController::class, 'financial'])->name('financial');
});
