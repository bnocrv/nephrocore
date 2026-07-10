<?php

use App\Modules\Pharmacy\Http\Controllers\MedicationReconciliationController;
use App\Modules\Pharmacy\Http\Controllers\PharmacyDashboardController;
use App\Modules\Pharmacy\Http\Controllers\PharmacyDispensationController;
use App\Modules\Pharmacy\Http\Controllers\PharmacyDispensationItemController;
use App\Modules\Pharmacy\Http\Controllers\PharmacyInterventionController;
use App\Modules\Pharmacy\Http\Controllers\PharmacyPrescriptionReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('pharmacy')->name('pharmacy.')->middleware('module.access:clinical')->group(function (): void {
    Route::get('/', PharmacyDashboardController::class)->middleware('permission:pharmacy.view')->name('index');
    Route::get('dashboard', PharmacyDashboardController::class)->middleware('permission:pharmacy.dashboard')->name('dashboard');
    Route::get('reviews', [PharmacyPrescriptionReviewController::class, 'index'])->middleware('permission:pharmacy_reviews.view')->name('reviews.index');
    Route::get('reviews/{review}', [PharmacyPrescriptionReviewController::class, 'show'])->middleware('permission:pharmacy_reviews.view')->name('reviews.show');
    Route::patch('reviews/{review}/approve', [PharmacyPrescriptionReviewController::class, 'approve'])->middleware('permission:pharmacy_reviews.approve')->name('reviews.approve');
    Route::patch('reviews/{review}/reject', [PharmacyPrescriptionReviewController::class, 'reject'])->middleware('permission:pharmacy_reviews.reject')->name('reviews.reject');
    Route::post('reviews/{review}/interventions', [PharmacyPrescriptionReviewController::class, 'intervention'])->middleware('permission:pharmacy_interventions.create')->name('reviews.interventions.store');
    Route::get('dispensations', [PharmacyDispensationController::class, 'index'])->middleware('permission:pharmacy_dispensations.view')->name('dispensations.index');
    Route::get('dispensations/create', [PharmacyDispensationController::class, 'create'])->middleware('permission:pharmacy_dispensations.create')->name('dispensations.create');
    Route::post('dispensations', [PharmacyDispensationController::class, 'store'])->middleware('permission:pharmacy_dispensations.create')->name('dispensations.store');
    Route::get('dispensations/{dispensation}', [PharmacyDispensationController::class, 'show'])->middleware('permission:pharmacy_dispensations.view')->name('dispensations.show');
    Route::patch('dispensations/{dispensation}/separate', [PharmacyDispensationController::class, 'separate'])->middleware('permission:pharmacy_dispensations.separate')->name('dispensations.separate');
    Route::patch('dispensations/{dispensation}/dispense', [PharmacyDispensationController::class, 'dispense'])->middleware('permission:pharmacy_dispensations.dispense')->name('dispensations.dispense');
    Route::patch('dispensations/{dispensation}/deliver', [PharmacyDispensationController::class, 'deliver'])->middleware('permission:pharmacy_dispensations.deliver')->name('dispensations.deliver');
    Route::patch('dispensations/{dispensation}/cancel', [PharmacyDispensationController::class, 'cancel'])->middleware('permission:pharmacy_dispensations.cancel')->name('dispensations.cancel');
    Route::post('dispensations/{dispensation}/items', [PharmacyDispensationItemController::class, 'store'])->middleware('permission:pharmacy_dispensations.separate')->name('dispensations.items.store');
    Route::patch('dispensations/{dispensation}/items/{item}/return', [PharmacyDispensationItemController::class, 'return'])->middleware('permission:pharmacy_dispensations.dispense')->name('dispensations.items.return');
    Route::patch('dispensations/{dispensation}/items/{item}/waste', [PharmacyDispensationItemController::class, 'waste'])->middleware('permission:pharmacy_dispensations.dispense')->name('dispensations.items.waste');
    Route::get('interventions', [PharmacyInterventionController::class, 'index'])->middleware('permission:pharmacy_interventions.view')->name('interventions.index');
    Route::get('interventions/{intervention}', [PharmacyInterventionController::class, 'show'])->middleware('permission:pharmacy_interventions.view')->name('interventions.show');
    Route::patch('interventions/{intervention}/resolve', [PharmacyInterventionController::class, 'resolve'])->middleware('permission:pharmacy_interventions.resolve')->name('interventions.resolve');
    Route::get('reconciliations', [MedicationReconciliationController::class, 'index'])->middleware('permission:medication_reconciliations.view')->name('reconciliations.index');
    Route::get('reconciliations/create', [MedicationReconciliationController::class, 'create'])->middleware('permission:medication_reconciliations.create')->name('reconciliations.create');
    Route::post('reconciliations', [MedicationReconciliationController::class, 'store'])->middleware('permission:medication_reconciliations.create')->name('reconciliations.store');
    Route::get('reconciliations/{reconciliation}', [MedicationReconciliationController::class, 'show'])->middleware('permission:medication_reconciliations.view')->name('reconciliations.show');
    Route::get('reconciliations/{reconciliation}/edit', [MedicationReconciliationController::class, 'edit'])->middleware('permission:medication_reconciliations.update')->name('reconciliations.edit');
    Route::put('reconciliations/{reconciliation}', [MedicationReconciliationController::class, 'update'])->middleware('permission:medication_reconciliations.update')->name('reconciliations.update');
    Route::patch('reconciliations/{reconciliation}/complete', [MedicationReconciliationController::class, 'complete'])->middleware('permission:medication_reconciliations.complete')->name('reconciliations.complete');
});
