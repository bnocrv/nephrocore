<?php

use App\Modules\ClinicalProtocols\Http\Controllers\ClinicalProtocolController;
use Illuminate\Support\Facades\Route;

Route::prefix('clinical-protocols')->name('clinical-protocols.')->middleware('module.access:clinical_protocols')->group(function (): void {
    Route::get('/', [ClinicalProtocolController::class, 'index'])->middleware('permission:clinical_protocols.view')->name('index');
    Route::get('dashboard', [ClinicalProtocolController::class, 'dashboard'])->middleware('permission:clinical_protocols.view')->name('dashboard');
    Route::get('recommendations', [ClinicalProtocolController::class, 'recommendations'])->middleware('permission:clinical_protocols.view')->name('recommendations');
    Route::get('executions', [ClinicalProtocolController::class, 'executions'])->middleware('permission:clinical_protocols.view')->name('executions');
    Route::post('{protocol}/evaluate', [ClinicalProtocolController::class, 'evaluate'])->middleware('permission:clinical_protocols.execute')->name('evaluate');
    Route::post('executions/{execution}/approve', [ClinicalProtocolController::class, 'approve'])->middleware('permission:clinical_protocols.approve')->name('executions.approve');
    Route::post('executions/{execution}/reject', [ClinicalProtocolController::class, 'reject'])->middleware('permission:clinical_protocols.approve')->name('executions.reject');
});
