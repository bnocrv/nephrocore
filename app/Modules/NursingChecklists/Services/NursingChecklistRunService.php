<?php

namespace App\Modules\NursingChecklists\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\TimelineEventCategory;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventType;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentStatus;
use App\Modules\Dialysis\Enums\HemodialysisIncidentType;
use App\Modules\Dialysis\Enums\MonitoringAlertLevel;
use App\Modules\Dialysis\Enums\MonitoringAlertStatus;
use App\Modules\Dialysis\Enums\MonitoringAlertType;
use App\Modules\Dialysis\Models\HemodialysisMonitoringAlert;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;
use App\Modules\NursingChecklists\Models\NursingChecklistRunItem;
use App\Modules\NursingChecklists\Models\NursingChecklistTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NursingChecklistRunService
{
    public function __construct(
        private readonly NursingChecklistValidationService $validation,
        private readonly AuditLogger $audit,
        private readonly NotificationService $notifications,
    ) {}

    public function start(NursingChecklistTemplate $template, array $data, User $actor): NursingChecklistRun
    {
        return DB::transaction(function () use ($template, $data, $actor): NursingChecklistRun {
            $template->loadMissing('items');
            $run = NursingChecklistRun::query()->create($data + [
                'template_id' => $template->id,
                'status' => NursingChecklistRunStatus::InProgress->value,
                'started_at' => now(),
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            foreach ($template->items as $item) {
                $run->runItems()->create([
                    'template_item_id' => $item->id,
                    'status' => NursingChecklistItemStatus::Pending->value,
                    'checked' => false,
                ]);
            }

            $this->audit->success('nursing_checklist.started', $run, $this->meta($run));
            $this->timeline($run, 'Checklist de enfermagem iniciado', TimelineEventSeverity::Info->value, $actor);

            return $run->refresh()->load(['template', 'runItems.templateItem']);
        });
    }

    public function answerItem(NursingChecklistRun $run, NursingChecklistRunItem $item, array $data, User $actor): NursingChecklistRunItem
    {
        if ($run->status === NursingChecklistRunStatus::Completed->value) {
            throw ValidationException::withMessages(['status' => 'Checklist concluído não deve ser editado livremente.']);
        }

        if ($item->checklist_run_id !== $run->id) {
            throw ValidationException::withMessages(['item' => 'Item não pertence a este checklist.']);
        }

        return DB::transaction(function () use ($run, $item, $data, $actor): NursingChecklistRunItem {
            $status = $data['status'] ?? $this->inferItemStatus($item, $data);
            $item->forceFill([
                'value' => $data['value'] ?? null,
                'checked' => (bool) ($data['checked'] ?? in_array($status, [NursingChecklistItemStatus::Completed->value, NursingChecklistItemStatus::Failed->value], true)),
                'status' => $status,
                'notes' => $data['notes'] ?? null,
                'completed_at' => $status === NursingChecklistItemStatus::Pending->value ? null : now(),
                'completed_by' => $status === NursingChecklistItemStatus::Pending->value ? null : $actor->id,
                'metadata' => $data['metadata'] ?? $item->metadata,
            ])->save();

            $run->forceFill([
                'status' => $status === NursingChecklistItemStatus::Failed->value && $item->templateItem?->blocks_completion
                    ? NursingChecklistRunStatus::Blocked->value
                    : NursingChecklistRunStatus::InProgress->value,
                'updated_by' => $actor->id,
            ])->save();

            $this->audit->success('nursing_checklist.item_answered', $item, $this->meta($run) + ['template_item_id' => $item->template_item_id, 'item_status' => $status]);

            if ($status === NursingChecklistItemStatus::Failed->value && ($item->templateItem?->generates_alert || $item->templateItem?->blocks_completion)) {
                $this->criticalFailure($run->refresh(), $item->refresh(), $actor);
            }

            return $item->refresh();
        });
    }

    public function complete(NursingChecklistRun $run, User $actor): NursingChecklistRun
    {
        $run->loadMissing(['template', 'runItems.templateItem']);
        $problems = $this->validation->completionProblems($run);
        if ($problems !== []) {
            $run->forceFill(['status' => NursingChecklistRunStatus::Blocked->value, 'updated_by' => $actor->id])->save();
            $this->audit->blocked('nursing_checklist.blocked', $run, $this->meta($run) + ['problems' => $problems]);
            $this->timeline($run, 'Checklist bloqueado', TimelineEventSeverity::Warning->value, $actor, implode('; ', $problems));
            throw ValidationException::withMessages(['checklist' => $problems]);
        }

        $run->forceFill([
            'status' => NursingChecklistRunStatus::Completed->value,
            'completed_at' => now(),
            'updated_by' => $actor->id,
        ])->save();

        $this->audit->success('nursing_checklist.completed', $run, $this->meta($run));
        $this->timeline($run, 'Checklist de enfermagem concluído', TimelineEventSeverity::Info->value, $actor);

        return $run->refresh();
    }

    public function sign(NursingChecklistRun $run, User $actor): NursingChecklistRun
    {
        if ($run->status !== NursingChecklistRunStatus::Completed->value) {
            throw ValidationException::withMessages(['status' => 'Somente checklists concluídos podem ser assinados.']);
        }

        $run->forceFill(['signed_at' => now(), 'signed_by' => $actor->id, 'updated_by' => $actor->id])->save();
        $this->audit->success('nursing_checklist.signed', $run, $this->meta($run));
        $this->timeline($run, 'Checklist de enfermagem assinado', TimelineEventSeverity::Info->value, $actor);

        return $run->refresh();
    }

    public function cancel(NursingChecklistRun $run, string $notes, User $actor): NursingChecklistRun
    {
        if ($run->status === NursingChecklistRunStatus::Completed->value) {
            throw ValidationException::withMessages(['status' => 'Checklist concluído não pode ser cancelado.']);
        }

        $run->forceFill(['status' => NursingChecklistRunStatus::Cancelled->value, 'notes' => $notes, 'updated_by' => $actor->id])->save();
        $this->audit->warning('nursing_checklist.cancelled', $run, $this->meta($run) + ['notes' => $notes]);
        $this->timeline($run, 'Checklist de enfermagem cancelado', TimelineEventSeverity::Warning->value, $actor, $notes);

        return $run->refresh();
    }

    public function meta(NursingChecklistRun $run): array
    {
        return [
            'checklist_run_id' => $run->id,
            'template_id' => $run->template_id,
            'patient_id' => $run->patient_id,
            'session_id' => $run->hemodialysis_session_id,
            'unit_id' => $run->unit_id,
            'status' => $run->status,
        ];
    }

    private function inferItemStatus(NursingChecklistRunItem $item, array $data): string
    {
        $value = (string) ($data['value'] ?? '');
        $expected = $item->templateItem?->expected_value;
        if (($data['not_applicable'] ?? false) === true) {
            return NursingChecklistItemStatus::NotApplicable->value;
        }

        if ($expected !== null && $value !== '' && strcasecmp($value, (string) $expected) !== 0) {
            return NursingChecklistItemStatus::Failed->value;
        }

        return (bool) ($data['checked'] ?? false) || $value !== ''
            ? NursingChecklistItemStatus::Completed->value
            : NursingChecklistItemStatus::Pending->value;
    }

    private function criticalFailure(NursingChecklistRun $run, NursingChecklistRunItem $item, User $actor): void
    {
        $run->loadMissing(['template', 'hemodialysisSession', 'patient']);
        $title = 'Falha crítica em checklist de enfermagem';
        $message = $item->templateItem?->label ?? 'Item crítico falhou';

        if ($run->hemodialysis_session_id) {
            HemodialysisMonitoringAlert::query()->create([
                'unit_id' => $run->unit_id,
                'patient_id' => $run->patient_id,
                'hemodialysis_session_id' => $run->hemodialysis_session_id,
                'machine_id' => $run->machine_id,
                'station_id' => $run->station_id,
                'alert_type' => MonitoringAlertType::ManualAlert->value,
                'alert_level' => MonitoringAlertLevel::Critical->value,
                'title' => $title,
                'message' => $message,
                'code' => 'NURSING_CHECKLIST_CRITICAL',
                'source' => 'nursing_checklist',
                'source_payload' => $this->meta($run) + ['run_item_id' => $item->id],
                'triggered_at' => now(),
                'status' => MonitoringAlertStatus::Open->value,
                'requires_action' => true,
                'metadata' => ['notes' => $item->notes],
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            if (($item->templateItem?->metadata['create_critical_event'] ?? false) === true) {
                HemodialysisSessionIncident::query()->create([
                    'unit_id' => $run->unit_id,
                    'patient_id' => $run->patient_id,
                    'hemodialysis_session_id' => $run->hemodialysis_session_id,
                    'incident_type' => HemodialysisIncidentType::Other->value,
                    'severity' => HemodialysisIncidentSeverity::Critical->value,
                    'title' => $title,
                    'description' => $message,
                    'occurred_at' => now(),
                    'requires_medical_review' => true,
                    'status' => HemodialysisIncidentStatus::Open->value,
                    'metadata' => $this->meta($run) + ['run_item_id' => $item->id],
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);
            }
        }

        $this->audit->critical('nursing_checklist.critical_failure', $item, $this->meta($run) + ['template_item_id' => $item->template_item_id]);
        $this->timeline($run, 'Item crítico do checklist falhou', TimelineEventSeverity::Critical->value, $actor, $message);
        $this->notifications->notifyPermission('nursing_checklists.view', [
            'title' => $title,
            'message' => $message,
            'category' => 'clinical',
            'severity' => 'critical',
            'unit_id' => $run->unit_id,
            'metadata' => $this->meta($run) + ['run_item_id' => $item->id],
            'action_url' => route('clinical.nursing.checklists.runs.show', $run),
            'action_label' => 'Ver checklist',
        ]);
    }

    private function timeline(NursingChecklistRun $run, string $title, string $severity, User $actor, ?string $description = null): void
    {
        if (! $run->patient_id) {
            return;
        }

        PatientTimelineEvent::query()->create([
            'unit_id' => $run->unit_id,
            'patient_id' => $run->patient_id,
            'event_type' => TimelineEventType::Occurrence->value,
            'category' => TimelineEventCategory::Nursing->value,
            'title' => $title,
            'description' => $description,
            'summary' => $run->template?->name,
            'source_type' => $run->getMorphClass(),
            'source_id' => $run->id,
            'source_label' => 'Checklist de enfermagem',
            'icon' => 'clipboard-check',
            'color' => $severity === TimelineEventSeverity::Critical->value ? 'red' : 'blue',
            'severity' => $severity,
            'visibility' => TimelineEventVisibility::Normal->value,
            'is_system_generated' => true,
            'is_clinically_relevant' => true,
            'requires_attention' => $severity === TimelineEventSeverity::Critical->value,
            'attention_reason' => $severity === TimelineEventSeverity::Critical->value ? 'Falha crítica em checklist de enfermagem' : null,
            'event_occurred_at' => now(),
            'recorded_at' => now(),
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
            'metadata' => $this->meta($run),
        ]);
    }
}
