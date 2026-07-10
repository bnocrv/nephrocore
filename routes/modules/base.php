<?php

use App\Http\Controllers\Admin\Base\DoctorController;
use App\Http\Controllers\Admin\Base\EmployeeController;
use App\Http\Controllers\Admin\Base\EquipmentController;
use App\Http\Controllers\Admin\Base\HealthInsuranceProviderController;
use App\Http\Controllers\Admin\Base\MedicationController;
use App\Http\Controllers\Admin\Base\PatientController;
use App\Http\Controllers\Admin\Base\RoomController;
use App\Http\Controllers\Admin\Base\SupplierController;
use App\Http\Controllers\Admin\Base\SupplyController;
use App\Http\Controllers\Admin\Base\UnitController;
use Illuminate\Support\Facades\Route;

// Base registry routes keep master data used across clinical, operational, inventory, and administrative workflows.
Route::prefix('base')->name('base.')->group(function () {
    Route::get('patients', [PatientController::class, 'index'])
        ->middleware('permission:patients.view')
        ->name('patients.index');
    Route::get('patients/create', [PatientController::class, 'create'])
        ->middleware('permission:patients.create')
        ->name('patients.create');
    Route::post('patients', [PatientController::class, 'store'])
        ->middleware('permission:patients.create')
        ->name('patients.store');
    Route::get('patients/{patient}', [PatientController::class, 'show'])
        ->middleware('permission:patients.view')
        ->name('patients.show');
    Route::get('patients/{patient}/edit', [PatientController::class, 'edit'])
        ->middleware('permission:patients.update')
        ->name('patients.edit');
    Route::match(['put', 'patch'], 'patients/{patient}', [PatientController::class, 'update'])
        ->middleware('permission:patients.update')
        ->name('patients.update');
    Route::delete('patients/{patient}', [PatientController::class, 'destroy'])
        ->middleware(['permission:patients.delete', 'sensitive.confirmed'])
        ->name('patients.destroy');

    Route::put('patients/{patient}/medical-record', [PatientController::class, 'updateMedicalRecord'])
        ->middleware('permission:clinical_records.manage')
        ->name('patients.medical-record.update');
    Route::post('patients/{patient}/evolutions', [PatientController::class, 'storeEvolution'])
        ->middleware('permission:clinical_records.manage')
        ->name('patients.evolutions.store');
    Route::post('patients/{patient}/alerts', [PatientController::class, 'storeAlert'])
        ->middleware('permission:clinical_records.manage')
        ->name('patients.alerts.store');

    Route::middleware('permission:base_registries.view')->group(function () {
        Route::resource('employees', EmployeeController::class);
        Route::resource('doctors', DoctorController::class);
        Route::resource('health-insurance-providers', HealthInsuranceProviderController::class)
            ->parameters(['health-insurance-providers' => 'health_insurance_provider']);
        Route::resource('units', UnitController::class);
        Route::resource('rooms', RoomController::class);
        Route::resource('equipment', EquipmentController::class)->parameters(['equipment' => 'equipment']);
        Route::resource('medications', MedicationController::class);
        Route::resource('supplies', SupplyController::class);
        Route::resource('suppliers', SupplierController::class);
    });
});
