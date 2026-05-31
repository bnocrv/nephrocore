<?php

use App\Modules\Billing\Http\Controllers\InsurancePlanController;
use App\Modules\Billing\Http\Controllers\InsuranceProviderController;
use App\Modules\Billing\Http\Controllers\PatientInsuranceController;
use Illuminate\Support\Facades\Route;

// Billing routes will support SUS billing, private insurance workflows, TISS exchanges, denials, and revenue controls.
Route::resource('insurance-providers', InsuranceProviderController::class)->except('destroy')->parameters(['insurance-providers' => 'provider']);
Route::resource('insurance-plans', InsurancePlanController::class)->except('destroy')->parameters(['insurance-plans' => 'plan']);
Route::resource('patient-insurances', PatientInsuranceController::class)->except('destroy')->parameters(['patient-insurances' => 'patientInsurance']);
Route::patch('patient-insurances/{patientInsurance}/activate', [PatientInsuranceController::class, 'activate'])->name('patient-insurances.activate');
Route::patch('patient-insurances/{patientInsurance}/deactivate', [PatientInsuranceController::class, 'deactivate'])->name('patient-insurances.deactivate');
Route::patch('patient-insurances/{patientInsurance}/set-primary', [PatientInsuranceController::class, 'setPrimary'])->name('patient-insurances.set-primary');
