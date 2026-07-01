<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Services\InventoryBatchTraceQueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryBatchTraceController extends Controller
{
    public function trace(InventoryBatch $batch, InventoryBatchTraceQueryService $query, Request $request): View
    {
        $this->authorize('view', $batch);
        abort_unless($request->user()->hasPermission('inventory_traceability.view'), 403);
        app(AuditLogger::class)->info('inventory.batch_trace_viewed', $batch, ['batch_id' => $batch->id, 'unit_id' => $batch->unit_id], $request);

        return view('pages.inventory.traceability.batch', $query->fullTrace($batch));
    }

    public function patients(InventoryBatch $batch, InventoryBatchTraceQueryService $query, Request $request): View
    {
        $this->authorize('view', $batch);
        abort_unless($request->user()->hasPermission('inventory_traceability.patient_exposure'), 403);
        app(AuditLogger::class)->warning('inventory.patient_exposure_viewed', $batch, ['batch_id' => $batch->id, 'unit_id' => $batch->unit_id], $request);

        return view('pages.inventory.traceability.patients', ['batch' => $batch->load('item'), 'patients' => $query->exposedPatients($batch)]);
    }

    public function sessions(InventoryBatch $batch, InventoryBatchTraceQueryService $query, Request $request): View
    {
        $this->authorize('view', $batch);
        abort_unless($request->user()->hasPermission('inventory_traceability.patient_exposure'), 403);

        return view('pages.inventory.traceability.sessions', ['batch' => $batch->load('item'), 'sessions' => $query->impactedSessions($batch)]);
    }

    public function locations(InventoryBatch $batch, InventoryBatchTraceQueryService $query, Request $request): View
    {
        $this->authorize('view', $batch);
        abort_unless($request->user()->hasPermission('inventory_traceability.view'), 403);

        return view('pages.inventory.traceability.locations', ['batch' => $batch->load('item'), 'locations' => $query->locations($batch)]);
    }
}
