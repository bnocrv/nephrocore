<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Enums\InventoryBatchTraceEventType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;

class InventoryRecallImpactService
{
    public function batchImpact(InventoryBatch $batch): array
    {
        $consumed = $batch->traceEvents()->where('event_type', InventoryBatchTraceEventType::Consumed->value);

        return [
            'affected_quantity' => (float) $batch->quantity_available + (float) (clone $consumed)->sum('quantity'),
            'located_quantity' => (float) $batch->quantity_available,
            'consumed_quantity' => (float) (clone $consumed)->sum('quantity'),
            'patients_count' => (clone $consumed)->whereNotNull('patient_id')->distinct('patient_id')->count('patient_id'),
            'sessions_count' => (clone $consumed)->whereNotNull('hemodialysis_session_id')->distinct('hemodialysis_session_id')->count('hemodialysis_session_id'),
            'patients' => (clone $consumed)->with('patient')->whereNotNull('patient_id')->get()->pluck('patient')->filter()->unique('id')->values(),
            'sessions' => (clone $consumed)->with('hemodialysisSession')->whereNotNull('hemodialysis_session_id')->get()->pluck('hemodialysisSession')->filter()->unique('id')->values(),
        ];
    }

    public function recallImpact(InventoryBatchRecall $recall): array
    {
        $items = $recall->recallItems()->with('batch.item')->get();
        $batches = $items->pluck('batch')->filter();
        $impacts = $batches->map(fn (InventoryBatch $batch) => ['batch' => $batch] + $this->batchImpact($batch));

        return [
            'recall' => $recall,
            'batches' => $impacts,
            'patients_count' => $impacts->sum('patients_count'),
            'sessions_count' => $impacts->sum('sessions_count'),
            'consumed_quantity' => $impacts->sum('consumed_quantity'),
            'located_quantity' => $impacts->sum('located_quantity'),
            'affected_quantity' => $impacts->sum('affected_quantity'),
        ];
    }
}
