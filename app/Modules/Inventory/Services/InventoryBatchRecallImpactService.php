<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Models\InventoryBatch;

class InventoryBatchRecallImpactService
{
    public function impact(InventoryBatch $batch): array
    {
        $consumed = $batch->traceEvents()->where('event_type', InventoryBatchTraceEventType::Consumed->value);

        return [
            'affected_quantity' => (float) $batch->quantity_available + (float) (clone $consumed)->sum('quantity'),
            'located_quantity' => (float) $batch->quantity_available,
            'consumed_quantity' => (float) (clone $consumed)->sum('quantity'),
            'patients' => (clone $consumed)->whereNotNull('patient_id')->distinct('patient_id')->count('patient_id'),
            'sessions' => (clone $consumed)->whereNotNull('hemodialysis_session_id')->distinct('hemodialysis_session_id')->count('hemodialysis_session_id'),
            'locations' => $batch->location ? collect([$batch->location]) : collect(),
        ];
    }
}
