<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ExamRequestItem;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;

class ExamCriticalAlertService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
        private readonly ExamRequestService $requests,
    ) {}

    public function handleResult(ExamRequestItem $item, User $actor, ?Request $request = null): void
    {
        $this->timeline($item, 'Resultado de exame lançado', $item->is_abnormal ? 'warning' : 'info', $actor, $request);

        if (! $item->is_critical) {
            return;
        }

        $this->auditLogger->critical('exam_results.critical', $item, $this->meta($item), $request);
        $this->requests->createMedicalRecordEntry($item->examRequest, $actor, true);
        $this->timeline($item, 'Resultado crítico de exame', 'critical', $actor, $request);
        $this->notifications->notifyPermission('exam_results.review', [
            'title' => 'Resultado crítico de exame',
            'message' => $item->patient->display_name.' - '.$item->exam_name,
            'category' => 'clinical',
            'severity' => 'critical',
            'unit_id' => $item->unit_id,
            'metadata' => $this->meta($item),
            'action_url' => route('clinical.patients.medical-record.exams.show', [$item->patient_id, $item->examRequest]),
        ]);
    }

    public function timeline(ExamRequestItem $item, string $title, string $severity, User $actor, ?Request $request = null): void
    {
        $this->timeline->automatic($item->patient, [
            'event_type' => 'exam_result',
            'category' => 'medical_record',
            'title' => $title,
            'summary' => $item->exam_name.': '.$item->result_summary,
            'severity' => $severity,
            'visibility' => 'restricted',
            'is_important' => $item->is_critical || $severity === 'critical',
            'metadata' => $this->meta($item),
        ], $actor, $item, $request);
    }

    private function meta(ExamRequestItem $item): array
    {
        return ['patient_id' => $item->patient_id, 'exam_request_id' => $item->exam_request_id, 'exam_item_id' => $item->id, 'unit_id' => $item->unit_id, 'status' => $item->status, 'critical' => $item->is_critical];
    }
}
