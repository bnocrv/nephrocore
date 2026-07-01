<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\ExamItemStatus;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use App\Modules\Clinical\Models\ExamCatalogItem;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ExamRequestItemService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function add(ExamRequest $examRequest, array $data, User $actor, ?Request $request = null): ExamRequestItem
    {
        $this->ensureOpen($examRequest);
        $catalog = isset($data['exam_catalog_item_id']) ? ExamCatalogItem::query()->find($data['exam_catalog_item_id']) : null;
        $item = ExamRequestItem::query()->create([
            'unit_id' => $examRequest->unit_id,
            'patient_id' => $examRequest->patient_id,
            'exam_request_id' => $examRequest->id,
            'exam_catalog_item_id' => $catalog?->id,
            'exam_name' => $data['exam_name'] ?? $catalog?->name,
            'exam_code' => $data['exam_code'] ?? $catalog?->code,
            'category' => $data['category'] ?? $catalog?->category,
            'sample_type' => $data['sample_type'] ?? $catalog?->sample_type,
            'priority' => $data['priority'] ?? $catalog?->default_priority ?? $examRequest->priority,
            'reference_range' => $data['reference_range'] ?? $catalog?->reference_range,
            'result_unit' => $data['result_unit'] ?? $catalog?->unit_of_measure,
            'status' => ExamItemStatus::Pending->value,
            'metadata' => $data['metadata'] ?? null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
        $this->auditLogger->success('exam_items.created', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    public function update(ExamRequestItem $item, array $data, User $actor, ?Request $request = null): ExamRequestItem
    {
        $this->ensureOpen($item->examRequest);
        $old = $item->only(array_keys($data));
        $item->fill($data + ['updated_by' => $actor->id])->save();
        $this->auditLogger->log(['event' => 'exam_items.updated', 'auditable' => $item, 'old_values' => $old, 'new_values' => $item->only(array_keys($data)), 'metadata' => $this->meta($item), 'request' => $request]);

        return $item->refresh();
    }

    public function cancel(ExamRequestItem $item, User $actor, ?Request $request = null): ExamRequestItem
    {
        $this->ensureOpen($item->examRequest);
        $item->forceFill(['status' => ExamItemStatus::Cancelled->value, 'updated_by' => $actor->id])->save();
        $this->auditLogger->warning('exam_items.cancelled', $item, $this->meta($item), $request);

        return $item->refresh();
    }

    private function ensureOpen(ExamRequest $examRequest): void
    {
        if ($examRequest->status === ExamRequestStatus::Cancelled->value) {
            throw ValidationException::withMessages(['status' => 'Solicitação cancelada não aceita alterações.']);
        }
    }

    private function meta(ExamRequestItem $item): array
    {
        return ['patient_id' => $item->patient_id, 'exam_request_id' => $item->exam_request_id, 'exam_item_id' => $item->id, 'unit_id' => $item->unit_id, 'status' => $item->status, 'critical' => $item->is_critical];
    }
}
