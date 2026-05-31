<?php

use App\Modules\Inventory\Http\Controllers\InventoryAlertController;
use App\Modules\Inventory\Http\Controllers\InventoryBatchController;
use App\Modules\Inventory\Http\Controllers\InventoryBatchRecallController;
use App\Modules\Inventory\Http\Controllers\InventoryBatchRecallItemController;
use App\Modules\Inventory\Http\Controllers\InventoryBatchTraceController;
use App\Modules\Inventory\Http\Controllers\InventoryBatchTraceReportController;
use App\Modules\Inventory\Http\Controllers\InventoryCountController;
use App\Modules\Inventory\Http\Controllers\InventoryDashboardController;
use App\Modules\Inventory\Http\Controllers\InventoryDisposalController;
use App\Modules\Inventory\Http\Controllers\InventoryExpirationAlertController;
use App\Modules\Inventory\Http\Controllers\InventoryItemController;
use App\Modules\Inventory\Http\Controllers\InventoryMovementController;
use App\Modules\Inventory\Http\Controllers\InventoryRecallAlertController;
use App\Modules\Inventory\Http\Controllers\InventoryRecallImpactController;
use App\Modules\Inventory\Http\Controllers\InventorySafetyBlockController;
use App\Modules\Inventory\Http\Controllers\InventorySafetyDashboardController;
use App\Modules\Inventory\Http\Controllers\InventoryTraceabilityController;
use App\Modules\Inventory\Http\Controllers\InventoryTransferController;
use Illuminate\Support\Facades\Route;

Route::prefix('inventory')->name('inventory.')->middleware('module.access:inventory')->group(function (): void {
    Route::get('/', InventoryDashboardController::class)->middleware('permission:inventory.view')->name('index');
    Route::get('dashboard', InventoryDashboardController::class)->middleware('permission:inventory.dashboard')->name('dashboard');
    Route::get('safety', InventorySafetyDashboardController::class)->middleware('permission:inventory_safety.view')->name('safety.dashboard');
    Route::get('safety/expiration-alerts', [InventoryExpirationAlertController::class, 'index'])->middleware('permission:inventory_expiration_alerts.view')->name('safety.expiration-alerts');
    Route::get('safety/recall-alerts', [InventoryRecallAlertController::class, 'index'])->middleware('permission:inventory_recall_alerts.view')->name('safety.recall-alerts');
    Route::get('safety/blocks', [InventorySafetyBlockController::class, 'index'])->middleware('permission:inventory_safety.view')->name('safety.blocks');
    Route::patch('safety/expiration-alerts/{alert}/acknowledge', [InventoryExpirationAlertController::class, 'acknowledge'])->middleware('permission:inventory_expiration_alerts.resolve')->name('safety.expiration-alerts.acknowledge');
    Route::patch('safety/expiration-alerts/{alert}/resolve', [InventoryExpirationAlertController::class, 'resolve'])->middleware('permission:inventory_expiration_alerts.resolve')->name('safety.expiration-alerts.resolve');
    Route::get('traceability', InventoryTraceabilityController::class)->middleware('permission:inventory_traceability.view')->name('traceability.index');
    Route::get('traceability/reports', [InventoryBatchTraceReportController::class, 'index'])->middleware('permission:inventory_traceability.reports')->name('traceability.reports');
    Route::post('traceability/reports', [InventoryBatchTraceReportController::class, 'generate'])->middleware('permission:inventory_traceability.reports')->name('traceability.reports.generate');

    Route::get('items', [InventoryItemController::class, 'index'])->middleware('permission:inventory_items.view')->name('items.index');
    Route::get('items/create', [InventoryItemController::class, 'create'])->middleware('permission:inventory_items.create')->name('items.create');
    Route::post('items', [InventoryItemController::class, 'store'])->middleware('permission:inventory_items.create')->name('items.store');
    Route::get('items/{item}', [InventoryItemController::class, 'show'])->middleware('permission:inventory_items.view')->name('items.show');
    Route::get('items/{item}/edit', [InventoryItemController::class, 'edit'])->middleware('permission:inventory_items.update')->name('items.edit');
    Route::put('items/{item}', [InventoryItemController::class, 'update'])->middleware('permission:inventory_items.update')->name('items.update');

    Route::get('batches', [InventoryBatchController::class, 'index'])->middleware('permission:inventory_batches.view')->name('batches.index');
    Route::get('batches/create', [InventoryBatchController::class, 'create'])->middleware('permission:inventory_batches.create')->name('batches.create');
    Route::post('batches', [InventoryBatchController::class, 'store'])->middleware('permission:inventory_batches.create')->name('batches.store');
    Route::get('batches/{batch}/trace', [InventoryBatchTraceController::class, 'trace'])->middleware('permission:inventory_traceability.view')->name('batches.trace');
    Route::get('batches/{batch}/safety', [InventorySafetyDashboardController::class, 'batch'])->middleware('permission:inventory_safety.view')->name('batches.safety');
    Route::post('batches/{batch}/block', [InventorySafetyBlockController::class, 'block'])->middleware('permission:inventory_safety.block')->name('batches.block');
    Route::post('batches/{batch}/release', [InventorySafetyBlockController::class, 'release'])->middleware('permission:inventory_safety.release')->name('batches.release');
    Route::post('batches/{batch}/dispose', [InventoryDisposalController::class, 'dispose'])->middleware('permission:inventory_safety.dispose')->name('batches.dispose');
    Route::get('batches/{batch}/patients', [InventoryBatchTraceController::class, 'patients'])->middleware('permission:inventory_traceability.patient_exposure')->name('batches.patients');
    Route::get('batches/{batch}/sessions', [InventoryBatchTraceController::class, 'sessions'])->middleware('permission:inventory_traceability.patient_exposure')->name('batches.sessions');
    Route::get('batches/{batch}/locations', [InventoryBatchTraceController::class, 'locations'])->middleware('permission:inventory_traceability.view')->name('batches.locations');
    Route::get('batches/{batch}', [InventoryBatchController::class, 'show'])->middleware('permission:inventory_batches.view')->name('batches.show');

    Route::get('recalls', [InventoryBatchRecallController::class, 'index'])->middleware('permission:inventory_recalls.view')->name('recalls.index');
    Route::get('recalls/create', [InventoryBatchRecallController::class, 'create'])->middleware('permission:inventory_recalls.create')->name('recalls.create');
    Route::post('recalls', [InventoryBatchRecallController::class, 'store'])->middleware('permission:inventory_recalls.create')->name('recalls.store');
    Route::get('recalls/{recall}', [InventoryBatchRecallController::class, 'show'])->middleware('permission:inventory_recalls.view')->name('recalls.show');
    Route::get('recalls/{recall}/edit', [InventoryBatchRecallController::class, 'edit'])->middleware('permission:inventory_recalls.update')->name('recalls.edit');
    Route::put('recalls/{recall}', [InventoryBatchRecallController::class, 'update'])->middleware('permission:inventory_recalls.update')->name('recalls.update');
    Route::patch('recalls/{recall}/close', [InventoryBatchRecallController::class, 'close'])->middleware('permission:inventory_recalls.close')->name('recalls.close');
    Route::get('recalls/{recall}/impact', [InventoryRecallImpactController::class, 'impact'])->middleware('permission:inventory_recall_alerts.view')->name('recalls.impact');
    Route::get('recalls/{recall}/patients', [InventoryRecallImpactController::class, 'patients'])->middleware('permission:inventory_recall_alerts.patient_exposure')->name('recalls.patients');
    Route::get('recalls/{recall}/sessions', [InventoryRecallImpactController::class, 'sessions'])->middleware('permission:inventory_recall_alerts.patient_exposure')->name('recalls.sessions');
    Route::post('recalls/{recall}/items', [InventoryBatchRecallItemController::class, 'store'])->middleware('permission:inventory_recalls.update')->name('recalls.items.store');
    Route::patch('recall-items/{item}/quarantine', [InventoryBatchRecallItemController::class, 'quarantine'])->middleware('permission:inventory_recalls.quarantine')->name('recall-items.quarantine');
    Route::patch('recall-items/{item}/dispose', [InventoryBatchRecallItemController::class, 'dispose'])->middleware('permission:inventory_recalls.dispose')->name('recall-items.dispose');
    Route::patch('recall-items/{item}/release', [InventoryBatchRecallItemController::class, 'release'])->middleware('permission:inventory_recalls.release')->name('recall-items.release');

    Route::get('movements', [InventoryMovementController::class, 'index'])->middleware('permission:inventory_movements.view')->name('movements.index');
    Route::post('movements/entry', [InventoryMovementController::class, 'entry'])->middleware('permission:inventory_movements.entry')->name('movements.entry');
    Route::post('movements/exit', [InventoryMovementController::class, 'exit'])->middleware('permission:inventory_movements.exit')->name('movements.exit');
    Route::post('movements/adjustment', [InventoryMovementController::class, 'adjustment'])->middleware('permission:inventory_movements.adjust')->name('movements.adjustment');

    Route::get('transfers', [InventoryTransferController::class, 'index'])->middleware('permission:inventory_transfers.view')->name('transfers.index');
    Route::post('transfers', [InventoryTransferController::class, 'store'])->middleware('permission:inventory_transfers.request')->name('transfers.store');
    Route::patch('transfers/{transfer}/approve', [InventoryTransferController::class, 'approve'])->middleware('permission:inventory_transfers.approve')->name('transfers.approve');
    Route::patch('transfers/{transfer}/reject', [InventoryTransferController::class, 'reject'])->middleware('permission:inventory_transfers.approve')->name('transfers.reject');
    Route::patch('transfers/{transfer}/complete', [InventoryTransferController::class, 'complete'])->middleware('permission:inventory_transfers.complete')->name('transfers.complete');
    Route::patch('transfers/{transfer}/cancel', [InventoryTransferController::class, 'cancel'])->middleware('permission:inventory_transfers.complete')->name('transfers.cancel');

    Route::get('counts', [InventoryCountController::class, 'index'])->middleware('permission:inventory_counts.view')->name('counts.index');
    Route::post('counts', [InventoryCountController::class, 'store'])->middleware('permission:inventory_counts.create')->name('counts.store');
    Route::patch('counts/{count}/adjust', [InventoryCountController::class, 'adjust'])->middleware('permission:inventory_counts.adjust')->name('counts.adjust');

    Route::get('alerts', [InventoryAlertController::class, 'index'])->middleware('permission:inventory_alerts.view')->name('alerts.index');
});
