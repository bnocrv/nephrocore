<?php

namespace App\Modules\Inventory\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Inventory\Enums\InventoryTraceReportType;
use App\Modules\Inventory\Models\InventoryBatch;
use App\Modules\Inventory\Models\InventoryBatchRecall;
use App\Modules\Inventory\Models\InventoryBatchTraceReport;
use Illuminate\Http\Request;

class InventoryBatchTraceReportService
{
    public function __construct(private readonly InventoryBatchAnvisaReportService $anvisa, private readonly AuditLogger $audit) {}

    public function generate(array $data, User $actor, ?Request $request = null): InventoryBatchTraceReport
    {
        $type = $data['report_type'] instanceof InventoryTraceReportType
            ? $data['report_type']
            : InventoryTraceReportType::from($data['report_type']);
        $batch = isset($data['batch_id']) ? InventoryBatch::query()->find($data['batch_id']) : null;
        $recall = isset($data['recall_id']) ? InventoryBatchRecall::query()->find($data['recall_id']) : null;
        $metadata = $this->metadataFor($type, $batch, $recall, $data);

        $report = InventoryBatchTraceReport::query()->create([
            'unit_id' => $data['unit_id'] ?? $batch?->unit_id ?? $recall?->unit_id ?? session('current_unit_id'),
            'batch_id' => $batch?->id,
            'item_id' => $data['item_id'] ?? $batch?->item_id,
            'report_type' => $type->value,
            'title' => $data['title'] ?? $type->label(),
            'filters' => $data['filters'] ?? array_filter(['batch_id' => $batch?->id, 'recall_id' => $recall?->id]),
            'generated_at' => now(),
            'generated_by' => $actor->id,
            'metadata' => $metadata,
        ]);

        $this->audit->info('inventory.trace_report_generated', $report, ['report_id' => $report->id, 'report_type' => $type->value, 'batch_id' => $batch?->id, 'unit_id' => $report->unit_id], $request);

        return $report;
    }

    private function metadataFor(InventoryTraceReportType $type, ?InventoryBatch $batch, ?InventoryBatchRecall $recall, array $data): array
    {
        if ($recall && $type === InventoryTraceReportType::RecallReport) {
            return ['anvisa' => $this->anvisa->recallDossier($recall)];
        }

        if ($batch) {
            return ['anvisa' => $this->anvisa->batchDossier($batch)];
        }

        return ['filters' => $data['filters'] ?? []];
    }
}
