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

Route::prefix('insurance-billing')->name('insurance-billing.')->middleware('module.access:insurance_billing')->group(function (): void {
    Route::get('/', DashboardController::class)->middleware('permission:insurance_billing.view')->name('index');
    Route::get('dashboard', DashboardController::class)->middleware('permission:insurance_billing.dashboard')->name('dashboard');

    Route::get('batches', [BatchController::class, 'index'])->middleware('permission:insurance_billing_batches.view')->name('batches.index');
    Route::get('batches/create', [BatchController::class, 'create'])->middleware('permission:insurance_billing_batches.create')->name('batches.create');
    Route::post('batches', [BatchController::class, 'store'])->middleware('permission:insurance_billing_batches.create')->name('batches.store');
    Route::get('batches/{batch}', [BatchController::class, 'show'])->middleware('permission:insurance_billing_batches.view')->name('batches.show');
    Route::patch('batches/{batch}/validate', [BatchController::class, 'validateBatch'])->middleware('permission:insurance_billing_batches.validate')->name('batches.validate');
    Route::patch('batches/{batch}/generate-export', [BatchController::class, 'export'])->middleware('permission:insurance_billing_batches.export')->name('batches.export');
    Route::patch('batches/{batch}/submit', [BatchController::class, 'submit'])->middleware('permission:insurance_billing_batches.submit')->name('batches.submit');
    Route::patch('batches/{batch}/cancel', [BatchController::class, 'cancel'])->middleware('permission:insurance_billing_batches.cancel')->name('batches.cancel');
    Route::patch('batches/{batch}/close', [BatchController::class, 'close'])->middleware('permission:insurance_billing_batches.close')->name('batches.close');

    Route::get('guides', [GuideController::class, 'index'])->middleware('permission:insurance_billing_guides.view')->name('guides.index');
    Route::get('guides/create', [GuideController::class, 'create'])->middleware('permission:insurance_billing_guides.create')->name('guides.create');
    Route::post('guides', [GuideController::class, 'store'])->middleware('permission:insurance_billing_guides.create')->name('guides.store');
    Route::get('guides/{guide}', [GuideController::class, 'show'])->middleware('permission:insurance_billing_guides.view')->name('guides.show');
    Route::get('guides/{guide}/edit', [GuideController::class, 'edit'])->middleware('permission:insurance_billing_guides.update')->name('guides.edit');
    Route::put('guides/{guide}', [GuideController::class, 'update'])->middleware('permission:insurance_billing_guides.update')->name('guides.update');
    Route::patch('guides/{guide}/validate', [GuideController::class, 'validateGuide'])->middleware('permission:insurance_billing_guides.validate')->name('guides.validate');
    Route::patch('guides/{guide}/cancel', [GuideController::class, 'cancel'])->middleware('permission:insurance_billing_guides.cancel')->name('guides.cancel');
    Route::post('guides/{guide}/items', [GuideItemController::class, 'store'])->middleware('permission:insurance_billing_guides.update')->name('guides.items.store');
    Route::put('guides/{guide}/items/{item}', [GuideItemController::class, 'update'])->middleware('permission:insurance_billing_guides.update')->name('guides.items.update');
    Route::patch('guides/{guide}/items/{item}/cancel', [GuideItemController::class, 'cancel'])->middleware('permission:insurance_billing_guides.cancel')->name('guides.items.cancel');

    Route::get('exports', [ExportController::class, 'index'])->middleware('permission:insurance_billing_exports.view')->name('exports.index');
    Route::get('exports/{export}', [ExportController::class, 'show'])->middleware('permission:insurance_billing_exports.view')->name('exports.show');

    Route::get('glosses', [GlossController::class, 'index'])->middleware('permission:insurance_billing_glosses.view')->name('glosses.index');
    Route::get('glosses/{gloss}', [GlossController::class, 'show'])->middleware('permission:insurance_billing_glosses.view')->name('glosses.show');
    Route::patch('glosses/{gloss}/resolve', [GlossController::class, 'resolve'])->middleware('permission:insurance_billing_glosses.resolve')->name('glosses.resolve');
    Route::post('glosses/{gloss}/appeals', [AppealController::class, 'store'])->middleware('permission:insurance_billing_glosses.appeal')->name('glosses.appeals.store');
    Route::patch('gloss-appeals/{appeal}/submit', [AppealController::class, 'submit'])->middleware('permission:insurance_billing_glosses.appeal')->name('appeals.submit');
    Route::patch('gloss-appeals/{appeal}/respond', [AppealController::class, 'respond'])->middleware('permission:insurance_billing_glosses.resolve')->name('appeals.respond');

    Route::get('tiss-versions', [TissVersionController::class, 'index'])->middleware('permission:tiss_versions.view')->name('tiss-versions.index');
});
