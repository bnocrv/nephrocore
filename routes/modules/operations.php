<?php

use App\Modules\Operations\Http\Controllers\OperationalRealtimePanelController;
use Illuminate\Support\Facades\Route;

Route::prefix('operations')->name('operations.')->middleware('module.access:operations')->group(function (): void {
    Route::get('realtime-panel', [OperationalRealtimePanelController::class, 'index'])->middleware('permission:operations_realtime_panel.view')->name('realtime-panel.index');
    Route::get('realtime-panel/data', [OperationalRealtimePanelController::class, 'data'])->middleware('permission:operations_realtime_panel.live_data')->name('realtime-panel.data');
    Route::get('realtime-panel/unit-snapshot', [OperationalRealtimePanelController::class, 'unitSnapshot'])->middleware('permission:operations_realtime_panel.unit_snapshot')->name('realtime-panel.unit-snapshot');
    Route::get('realtime-panel/alerts', [OperationalRealtimePanelController::class, 'alerts'])->middleware('permission:operations_realtime_panel.alerts')->name('realtime-panel.alerts');
    Route::get('realtime-panel/flow', [OperationalRealtimePanelController::class, 'flow'])->middleware('permission:operations_realtime_panel.flow')->name('realtime-panel.flow');
});
