<?php

namespace App\Modules\Inventory\Services;

use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;

class InventoryBatchAnvisaReportService
{
    public function __construct(private readonly InventoryBatchTraceQueryService $trace) {}

    public function batchDossier(InventoryBatch $batch): array
    {
        $trace = $this->trace->fullTrace($batch);

        return [
            'batch' => $trace['batch'],
            'sanitary_status' => $this->sanitaryStatus($batch),
            'events' => $trace['events'],
            'patient_exposure' => $this->trace->exposedPatients($batch),
            'sessions' => $this->trace->impactedSessions($batch),
            'locations' => $this->trace->locations($batch),
            'recalls' => $trace['recalls'],
            'generated_at' => now(),
        ];
    }

    public function recallDossier(InventoryBatchRecall $recall): array
    {
        return [
            'recall' => $recall->load(['supplier', 'recallItems.batch.item', 'recallItems.batch.traceEvents.patient', 'recallItems.batch.traceEvents.hemodialysisSession']),
            'affected_batches' => $recall->recallItems()->count(),
            'affected_patients' => $recall->recallItems()->with('batch.traceEvents')->get()
                ->flatMap(fn ($item) => $item->batch?->traceEvents ?? collect())
                ->whereNotNull('patient_id')
                ->unique('patient_id')
                ->count(),
            'generated_at' => now(),
        ];
    }

    private function sanitaryStatus(InventoryBatch $batch): string
    {
        if ($batch->recallItems()->whereHas('recall', fn ($q) => $q->open())->exists()) {
            return 'recall_aberto';
        }

        return $batch->status?->value ?? (string) $batch->status;
    }
}
