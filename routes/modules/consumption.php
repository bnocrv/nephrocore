<?php

use App\Modules\Consumptions\Http\Controllers\PatientConsumptionController;
use App\Modules\Consumptions\Http\Controllers\PatientConsumptionDashboardController;
use App\Modules\Consumptions\Http\Controllers\PatientConsumptionItemController;
use App\Modules\Consumptions\Http\Controllers\PatientConsumptionProtocolController;
use Illuminate\Support\Facades\Route;

Route::prefix('consumptions')->name('consumptions.')->middleware('module.access:inventory')->group(function (): void {
    Route::get('dashboard', PatientConsumptionDashboardController::class)->middleware('permission:patient_consumptions.dashboard')->name('dashboard');
    Route::get('protocols', [PatientConsumptionProtocolController::class, 'index'])->middleware('permission:patient_consumption_protocols.view')->name('protocols.index');
    Route::get('protocols/create', [PatientConsumptionProtocolController::class, 'create'])->middleware('permission:patient_consumption_protocols.manage')->name('protocols.create');
    Route::post('protocols', [PatientConsumptionProtocolController::class, 'store'])->middleware('permission:patient_consumption_protocols.manage')->name('protocols.store');
    Route::get('protocols/{protocol}', [PatientConsumptionProtocolController::class, 'show'])->middleware('permission:patient_consumption_protocols.view')->name('protocols.show');
    Route::put('protocols/{protocol}', [PatientConsumptionProtocolController::class, 'update'])->middleware('permission:patient_consumption_protocols.manage')->name('protocols.update');

    Route::get('/', [PatientConsumptionController::class, 'index'])->middleware('permission:patient_consumptions.view')->name('index');
    Route::get('create', [PatientConsumptionController::class, 'create'])->middleware('permission:patient_consumptions.create')->name('create');
    Route::post('/', [PatientConsumptionController::class, 'store'])->middleware('permission:patient_consumptions.create')->name('store');
    Route::get('{consumption}', [PatientConsumptionController::class, 'show'])->middleware('permission:patient_consumptions.view')->name('show');
    Route::get('{consumption}/edit', [PatientConsumptionController::class, 'edit'])->middleware('permission:patient_consumptions.update')->name('edit');
    Route::put('{consumption}', [PatientConsumptionController::class, 'update'])->middleware('permission:patient_consumptions.update')->name('update');
    Route::post('{consumption}/items', [PatientConsumptionItemController::class, 'store'])->middleware('permission:patient_consumptions.update')->name('items.store');
    Route::patch('{consumption}/confirm', [PatientConsumptionController::class, 'confirm'])->middleware('permission:patient_consumptions.confirm')->name('confirm');
    Route::patch('{consumption}/cancel', [PatientConsumptionController::class, 'cancel'])->middleware('permission:patient_consumptions.cancel')->name('cancel');
    Route::patch('{consumption}/items/{item}/return', [PatientConsumptionItemController::class, 'return'])->middleware('permission:patient_consumptions.return')->name('items.return');
    Route::patch('{consumption}/items/{item}/waste', [PatientConsumptionItemController::class, 'waste'])->middleware('permission:patient_consumptions.waste')->name('items.waste');
});
