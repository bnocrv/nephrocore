<?php

use App\Modules\NursingSAE\Http\Controllers\NursingCarePlanController;
use App\Modules\NursingSAE\Http\Controllers\NursingDiagnosisController;
use App\Modules\NursingSAE\Http\Controllers\NursingEvolutionController;
use App\Modules\NursingSAE\Http\Controllers\NursingHistoryController;
use App\Modules\NursingSAE\Http\Controllers\NursingPrescriptionController;
use App\Modules\NursingSAE\Http\Controllers\NursingRiskAssessmentController;
use App\Modules\NursingSAE\Http\Controllers\NursingSAEController;
use App\Modules\NursingSAE\Http\Controllers\NursingSAEDashboardController;
use App\Modules\NursingSAE\NANDA\Http\Controllers\NandaCatalogController;
use App\Modules\NursingSAE\NANDA\Http\Controllers\NandaDiagnosisLinkController;
use App\Modules\NursingSAE\NANDA\Http\Controllers\NandaSuggestionController;
use App\Modules\NursingSAE\NIC\Http\Controllers\NicCatalogController;
use App\Modules\NursingSAE\NIC\Http\Controllers\NicPrescriptionController;
use App\Modules\NursingSAE\NIC\Http\Controllers\NicPrescriptionLinkController;
use App\Modules\NursingSAE\NIC\Http\Controllers\NicSuggestionController;
use Illuminate\Support\Facades\Route;

Route::prefix('nursing-sae')->name('nursing-sae.')->middleware('module.access:nursing_sae')->group(function (): void {
    Route::get('/', [NursingSAEController::class, 'index'])->middleware('permission:nursing_sae.view')->name('index');
    Route::get('dashboard', NursingSAEDashboardController::class)->middleware('permission:nursing_sae.dashboard')->name('dashboard');
    Route::get('nanda', [NandaCatalogController::class, 'index'])->middleware('permission:nursing_sae.nanda.view')->name('nanda.index');
    Route::get('nanda/data', [NandaCatalogController::class, 'data'])->middleware('permission:nursing_sae.nanda.view')->name('nanda.data');
    Route::get('nanda/{diagnosis}', [NandaCatalogController::class, 'show'])->middleware('permission:nursing_sae.nanda.view')->name('nanda.show');
    Route::get('nic', [NicCatalogController::class, 'index'])->middleware('permission:nursing_sae.nic.view')->name('nic.index');
    Route::get('nic/data', [NicCatalogController::class, 'data'])->middleware('permission:nursing_sae.nic.view')->name('nic.data');
    Route::get('nic/{intervention}', [NicCatalogController::class, 'show'])->middleware('permission:nursing_sae.nic.view')->name('nic.show');
    Route::post('/', [NursingSAEController::class, 'store'])->middleware('permission:nursing_sae.create')->name('store');
    Route::post('diagnoses/{diagnosis}/nanda-link', [NandaDiagnosisLinkController::class, 'link'])->middleware('permission:nursing_sae.nanda.link')->name('diagnoses.nanda-link');
    Route::delete('diagnoses/{diagnosis}/nanda-link', [NandaDiagnosisLinkController::class, 'destroy'])->middleware('permission:nursing_sae.nanda.link')->name('diagnoses.nanda-unlink');
    Route::post('prescriptions/{prescription}/nic-link', [NicPrescriptionLinkController::class, 'link'])->middleware('permission:nursing_sae.nic.link')->name('prescriptions.nic-link');
    Route::delete('prescriptions/{prescription}/nic-link', [NicPrescriptionLinkController::class, 'destroy'])->middleware('permission:nursing_sae.nic.link')->name('prescriptions.nic-unlink');
    Route::post('prescriptions/{prescription}/check', [NursingPrescriptionController::class, 'check'])->middleware('permission:nursing_sae.check_interventions')->name('prescriptions.check');
    Route::get('{record}', [NursingSAEController::class, 'show'])->middleware('permission:nursing_sae.view')->name('show');
    Route::put('{record}/history', [NursingHistoryController::class, 'update'])->middleware('permission:nursing_sae.update')->name('history.update');
    Route::post('{record}/diagnoses', [NursingDiagnosisController::class, 'store'])->middleware('permission:nursing_sae.update')->name('diagnoses.store');
    Route::get('{record}/nanda-suggestions', NandaSuggestionController::class)->middleware('permission:nursing_sae.nanda.suggest')->name('nanda.suggestions');
    Route::get('{record}/nic-suggestions', NicSuggestionController::class)->middleware('permission:nursing_sae.nic.suggest')->name('nic.suggestions');
    Route::post('{record}/diagnoses/nanda', [NandaDiagnosisLinkController::class, 'store'])->middleware('permission:nursing_sae.nanda.link')->name('diagnoses.nanda.store');
    Route::post('{record}/care-plans', [NursingCarePlanController::class, 'store'])->middleware('permission:nursing_sae.update')->name('care-plans.store');
    Route::post('{record}/prescriptions', [NursingPrescriptionController::class, 'store'])->middleware('permission:nursing_sae.update')->name('prescriptions.store');
    Route::post('{record}/prescriptions/nic', [NicPrescriptionController::class, 'store'])->middleware('permission:nursing_sae.nic.prescribe')->name('prescriptions.nic.store');
    Route::post('{record}/evolutions', [NursingEvolutionController::class, 'store'])->middleware('permission:nursing_sae.update')->name('evolutions.store');
    Route::post('{record}/risks', [NursingRiskAssessmentController::class, 'store'])->middleware('permission:nursing_sae.update')->name('risks.store');
    Route::post('{record}/close', [NursingSAEController::class, 'close'])->middleware('permission:nursing_sae.close')->name('close');
});
