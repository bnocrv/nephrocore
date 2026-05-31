<?php

use App\Modules\Consumptions\Http\Controllers\PatientConsumptionController;
use App\Modules\Consumptions\Http\Controllers\PatientConsumptionDashboardController;
use App\Modules\Consumptions\Http\Controllers\PatientConsumptionItemController;
use App\Modules\Consumptions\Http\Controllers\PatientConsumptionProtocolController;
use Illuminate\Support\Facades\Route;

Route::prefix('consumptions')->name('consumptions.')->group(function (): void {
    Route::get('dashboard', PatientConsumptionDashboardController::class)->name('dashboard');
    Route::get('protocols', [PatientConsumptionProtocolController::class, 'index'])->name('protocols.index');
    Route::get('protocols/create', [PatientConsumptionProtocolController::class, 'create'])->name('protocols.create');
    Route::post('protocols', [PatientConsumptionProtocolController::class, 'store'])->name('protocols.store');
    Route::get('protocols/{protocol}', [PatientConsumptionProtocolController::class, 'show'])->name('protocols.show');
    Route::put('protocols/{protocol}', [PatientConsumptionProtocolController::class, 'update'])->name('protocols.update');

    Route::get('/', [PatientConsumptionController::class, 'index'])->name('index');
    Route::get('create', [PatientConsumptionController::class, 'create'])->name('create');
    Route::post('/', [PatientConsumptionController::class, 'store'])->name('store');
    Route::get('{consumption}', [PatientConsumptionController::class, 'show'])->name('show');
    Route::get('{consumption}/edit', [PatientConsumptionController::class, 'edit'])->name('edit');
    Route::put('{consumption}', [PatientConsumptionController::class, 'update'])->name('update');
    Route::post('{consumption}/items', [PatientConsumptionItemController::class, 'store'])->name('items.store');
    Route::patch('{consumption}/confirm', [PatientConsumptionController::class, 'confirm'])->name('confirm');
    Route::patch('{consumption}/cancel', [PatientConsumptionController::class, 'cancel'])->name('cancel');
    Route::patch('{consumption}/items/{item}/return', [PatientConsumptionItemController::class, 'return'])->name('items.return');
    Route::patch('{consumption}/items/{item}/waste', [PatientConsumptionItemController::class, 'waste'])->name('items.waste');
});
