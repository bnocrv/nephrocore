<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\ExamItemStatus;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamResultService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly ExamCriticalAlertService $criticalAlerts,
        private readonly NotificationService $notifications,
    ) {}

    public function storeManualResult(ExamRequestItem $item, array $data, User $actor, ?Request $request = null): ExamRequestItem
    {
        if ($item->examRequest->status === ExamRequestStatus::Cancelled->value) {
            throw ValidationException::withMessages(['status' => 'Solicitação cancelada não aceita novos resultados.']);
        }
        if (($data['is_critical'] ?? false) && blank($data['critical_reason'] ?? null)) {
            throw ValidationException::withMessages(['critical_reason' => 'Resultado crítico exige motivo.']);
        }

        return DB::transaction(function () use ($item, $data, $actor, $request): ExamRequestItem {
            $old = $item->only(['result_value', 'result_unit', 'reference_range', 'result_text', 'is_abnormal', 'is_critical', 'critical_reason', 'status']);
            $item->forceFill([
                'result_value' => $data['result_value'] ?? null,
                'result_unit' => $data['result_unit'] ?? $item->result_unit,
                'reference_range' => $data['reference_range'] ?? $item->reference_range,
                'result_text' => $data['result_text'] ?? null,
                'is_abnormal' => (bool) ($data['is_abnormal'] ?? false),
                'is_critical' => (bool) ($data['is_critical'] ?? false),
                'critical_reason' => $data['critical_reason'] ?? null,
                'status' => ExamItemStatus::Resulted->value,
                'resulted_at' => $data['resulted_at'] ?? now(),
                'updated_by' => $actor->id,
            ])->save();

            $this->updateRequestStatus($item->examRequest);
            $this->auditLogger->log(['event' => 'exam_results.created', 'auditable' => $item, 'old_values' => $old, 'new_values' => $item->only(array_keys($old)), 'metadata' => $this->meta($item), 'request' => $request]);
            $this->criticalAlerts->handleResult($item->refresh(), $actor, $request);
            $this->notifications->notifyPermission('exam_results.view', ['title' => 'Resultado de exame disponível', 'message' => $item->patient->display_name.' - '.$item->exam_name, 'category' => 'clinical', 'severity' => $item->is_critical ? 'critical' : ($item->is_abnormal ? 'warning' : 'info'), 'unit_id' => $item->unit_id, 'metadata' => $this->meta($item)]);

            return $item->refresh();
        });
    }

    public function review(ExamRequestItem $item, User $actor, ?Request $request = null): ExamRequestItem
    {
        if (! in_array($item->status, [ExamItemStatus::Resulted->value, ExamItemStatus::Reviewed->value], true)) {
            throw ValidationException::withMessages(['status' => 'Somente resultado lançado pode ser revisado.']);
        }
        $item->forceFill(['status' => ExamItemStatus::Reviewed->value, 'reviewed_at' => now(), 'reviewed_by' => $actor->id, 'updated_by' => $actor->id])->save();
        $this->updateRequestStatus($item->examRequest);
        $this->auditLogger->success('exam_results.reviewed', $item, $this->meta($item), $request);
        $this->criticalAlerts->timeline($item, 'Resultado de exame revisado', 'info', $actor, $request);
        $this->notifications->notifyPermission('exam_results.view', ['title' => 'Exame revisado', 'message' => $item->patient->display_name.' - '.$item->exam_name, 'category' => 'clinical', 'severity' => 'info', 'unit_id' => $item->unit_id, 'metadata' => $this->meta($item)]);

        return $item->refresh();
    }

    public function updateRequestStatus(ExamRequest $examRequest): ExamRequest
    {
        $examRequest->load('items');
        $total = $examRequest->items->where('status', '!=', ExamItemStatus::Cancelled->value)->count();
        $resulted = $examRequest->items->whereIn('status', [ExamItemStatus::Resulted->value, ExamItemStatus::Reviewed->value])->count();
        $reviewed = $examRequest->items->where('status', ExamItemStatus::Reviewed->value)->count();
        $status = match (true) {
            $total > 0 && $reviewed === $total => ExamRequestStatus::Reviewed->value,
            $total > 0 && $resulted === $total => ExamRequestStatus::Resulted->value,
            $resulted > 0 => ExamRequestStatus::PartiallyResulted->value,
            default => $examRequest->status,
        };
        $examRequest->forceFill(['status' => $status, 'resulted_at' => $resulted > 0 ? ($examRequest->resulted_at ?? now()) : null])->save();

        return $examRequest->refresh();
    }

    private function meta(ExamRequestItem $item): array
    {
        return ['patient_id' => $item->patient_id, 'exam_request_id' => $item->exam_request_id, 'exam_item_id' => $item->id, 'unit_id' => $item->unit_id, 'status' => $item->status, 'critical' => $item->is_critical];
    }
}
