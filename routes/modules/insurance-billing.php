<?php

use App\Modules\InsuranceBilling\Http\Controllers\InsuranceBillingBatchController as BatchController;
use App\Modules\InsuranceBilling\Http\Controllers\InsuranceBillingDashboardController as DashboardController;
use App\Modules\InsuranceBilling\Http\Controllers\InsuranceBillingExportController as ExportController;
use App\Modules\InsuranceBilling\Http\Controllers\InsuranceBillingGlossController as GlossController;
use App\Modules\InsuranceBilling\Http\Controllers\InsuranceBillingGuideController as GuideController;
use App\Modules\InsuranceBilling\Http\Controllers\InsuranceBillingGuideItemController as GuideItemController;
use App\Modules\InsuranceBilling\Http\Controllers\InsuranceGlossAppealController as AppealController;
use App\Modules\InsuranceBilling\Http\Controllers\TissVersionController;
use Illuminate\Support\Facades\Route;

Route::prefix('insurance-billing')->name('insurance-billing.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('index');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('batches', [BatchController::class, 'index'])->name('batches.index');
    Route::get('batches/create', [BatchController::class, 'create'])->name('batches.create');
    Route::post('batches', [BatchController::class, 'store'])->name('batches.store');
    Route::get('batches/{batch}', [BatchController::class, 'show'])->name('batches.show');
    Route::patch('batches/{batch}/validate', [BatchController::class, 'validateBatch'])->name('batches.validate');
    Route::patch('batches/{batch}/generate-export', [BatchController::class, 'export'])->name('batches.export');
    Route::patch('batches/{batch}/submit', [BatchController::class, 'submit'])->name('batches.submit');
    Route::patch('batches/{batch}/cancel', [BatchController::class, 'cancel'])->name('batches.cancel');
    Route::patch('batches/{batch}/close', [BatchController::class, 'close'])->name('batches.close');

    Route::get('guides', [GuideController::class, 'index'])->name('guides.index');
    Route::get('guides/create', [GuideController::class, 'create'])->name('guides.create');
    Route::post('guides', [GuideController::class, 'store'])->name('guides.store');
    Route::get('guides/{guide}', [GuideController::class, 'show'])->name('guides.show');
    Route::get('guides/{guide}/edit', [GuideController::class, 'edit'])->name('guides.edit');
    Route::put('guides/{guide}', [GuideController::class, 'update'])->name('guides.update');
    Route::patch('guides/{guide}/validate', [GuideController::class, 'validateGuide'])->name('guides.validate');
    Route::patch('guides/{guide}/cancel', [GuideController::class, 'cancel'])->name('guides.cancel');
    Route::post('guides/{guide}/items', [GuideItemController::class, 'store'])->name('guides.items.store');
    Route::put('guides/{guide}/items/{item}', [GuideItemController::class, 'update'])->name('guides.items.update');
    Route::patch('guides/{guide}/items/{item}/cancel', [GuideItemController::class, 'cancel'])->name('guides.items.cancel');

    Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
    Route::get('exports/{export}', [ExportController::class, 'show'])->name('exports.show');

    Route::get('glosses', [GlossController::class, 'index'])->name('glosses.index');
    Route::get('glosses/{gloss}', [GlossController::class, 'show'])->name('glosses.show');
    Route::patch('glosses/{gloss}/resolve', [GlossController::class, 'resolve'])->name('glosses.resolve');
    Route::post('glosses/{gloss}/appeals', [AppealController::class, 'store'])->name('glosses.appeals.store');
    Route::patch('gloss-appeals/{appeal}/submit', [AppealController::class, 'submit'])->name('appeals.submit');
    Route::patch('gloss-appeals/{appeal}/respond', [AppealController::class, 'respond'])->name('appeals.respond');

    Route::get('tiss-versions', [TissVersionController::class, 'index'])->name('tiss-versions.index');
});
