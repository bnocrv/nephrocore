<?php

use App\Modules\Billing\Http\Controllers\InsurancePlanController;
use App\Modules\Billing\Http\Controllers\InsuranceProviderController;
use App\Modules\Billing\Http\Controllers\PatientInsuranceController;
use Illuminate\Support\Facades\Route;

// Billing routes will support SUS billing, private insurance workflows, TISS exchanges, denials, and revenue controls.
Route::get('insurance-providers', [InsuranceProviderController::class, 'index'])
    ->middleware('permission:insurance_providers.view')
    ->name('insurance-providers.index');
Route::get('insurance-providers/create', [InsuranceProviderController::class, 'create'])
    ->middleware('permission:insurance_providers.create')
    ->name('insurance-providers.create');
Route::post('insurance-providers', [InsuranceProviderController::class, 'store'])
    ->middleware('permission:insurance_providers.create')
    ->name('insurance-providers.store');
Route::get('insurance-providers/{provider}', [InsuranceProviderController::class, 'show'])
    ->middleware('permission:insurance_providers.view')
    ->name('insurance-providers.show');
Route::get('insurance-providers/{provider}/edit', [InsuranceProviderController::class, 'edit'])
    ->middleware('permission:insurance_providers.update')
    ->name('insurance-providers.edit');
Route::match(['put', 'patch'], 'insurance-providers/{provider}', [InsuranceProviderController::class, 'update'])
    ->middleware('permission:insurance_providers.update')
    ->name('insurance-providers.update');

Route::get('insurance-plans', [InsurancePlanController::class, 'index'])
    ->middleware('permission:insurance_plans.view')
    ->name('insurance-plans.index');
Route::get('insurance-plans/create', [InsurancePlanController::class, 'create'])
    ->middleware('permission:insurance_plans.create')
    ->name('insurance-plans.create');
Route::post('insurance-plans', [InsurancePlanController::class, 'store'])
    ->middleware('permission:insurance_plans.create')
    ->name('insurance-plans.store');
Route::get('insurance-plans/{plan}', [InsurancePlanController::class, 'show'])
    ->middleware('permission:insurance_plans.view')
    ->name('insurance-plans.show');
Route::get('insurance-plans/{plan}/edit', [InsurancePlanController::class, 'edit'])
    ->middleware('permission:insurance_plans.update')
    ->name('insurance-plans.edit');
Route::match(['put', 'patch'], 'insurance-plans/{plan}', [InsurancePlanController::class, 'update'])
    ->middleware('permission:insurance_plans.update')
    ->name('insurance-plans.update');

Route::get('patient-insurances', [PatientInsuranceController::class, 'index'])
    ->middleware('permission:patient_insurances.view')
    ->name('patient-insurances.index');
Route::get('patient-insurances/create', [PatientInsuranceController::class, 'create'])
    ->middleware('permission:patient_insurances.create')
    ->name('patient-insurances.create');
Route::post('patient-insurances', [PatientInsuranceController::class, 'store'])
    ->middleware('permission:patient_insurances.create')
    ->name('patient-insurances.store');
Route::get('patient-insurances/{patientInsurance}', [PatientInsuranceController::class, 'show'])
    ->middleware('permission:patient_insurances.view')
    ->name('patient-insurances.show');
Route::get('patient-insurances/{patientInsurance}/edit', [PatientInsuranceController::class, 'edit'])
    ->middleware('permission:patient_insurances.update')
    ->name('patient-insurances.edit');
Route::match(['put', 'patch'], 'patient-insurances/{patientInsurance}', [PatientInsuranceController::class, 'update'])
    ->middleware('permission:patient_insurances.update')
    ->name('patient-insurances.update');
Route::patch('patient-insurances/{patientInsurance}/activate', [PatientInsuranceController::class, 'activate'])
    ->middleware('permission:patient_insurances.activate')
    ->name('patient-insurances.activate');
Route::patch('patient-insurances/{patientInsurance}/deactivate', [PatientInsuranceController::class, 'deactivate'])
    ->middleware('permission:patient_insurances.deactivate')
    ->name('patient-insurances.deactivate');
Route::patch('patient-insurances/{patientInsurance}/set-primary', [PatientInsuranceController::class, 'setPrimary'])
    ->middleware('permission:patient_insurances.update')
    ->name('patient-insurances.set-primary');
