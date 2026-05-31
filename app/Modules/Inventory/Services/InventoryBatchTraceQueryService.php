<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchTraceEvent;

class InventoryBatchTraceQueryService
{
    public function fullTrace(InventoryBatch $batch): array
    {
        return [
            'batch' => $batch->load(['item', 'supplier', 'location']),
            'events' => $batch->traceEvents()->with(['movement', 'patient', 'hemodialysisSession', 'location'])->orderBy('occurred_at')->get(),
            'recalls' => $batch->recallItems()->with('recall')->latest()->get(),
            'current_location' => $batch->location,
        ];
    }

    public function exposedPatients(InventoryBatch $batch)
    {
        return InventoryBatchTraceEvent::query()->with('patient')->where('batch_id', $batch->id)->where('event_type', InventoryBatchTraceEventType::Consumed->value)->whereNotNull('patient_id')->get()->unique('patient_id')->values();
    }

    public function impactedSessions(InventoryBatch $batch)
    {
        return InventoryBatchTraceEvent::query()->with('hemodialysisSession.patient')->where('batch_id', $batch->id)->whereNotNull('hemodialysis_session_id')->get()->unique('hemodialysis_session_id')->values();
    }

    public function locations(InventoryBatch $batch)
    {
        return InventoryBatchTraceEvent::query()->with('location')->where('batch_id', $batch->id)->whereNotNull('location_id')->latest('occurred_at')->get()->unique('location_id')->values();
    }

    public function consumptionByPeriod(?int $unitId, $from, $to)
    {
        return InventoryBatchTraceEvent::query()->with(['batch.item', 'patient'])->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->where('event_type', InventoryBatchTraceEventType::Consumed->value)->whereBetween('occurred_at', [$from, $to])->get();
    }
}
