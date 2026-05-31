<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\ClinicalConditionSeverity;
use App\Modules\Clinical\Enums\ClinicalConditionStatus;
use App\Modules\Clinical\Enums\ClinicalConditionType;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientClinicalCondition;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientClinicalConditionService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientClinicalCondition
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientClinicalCondition {
            $this->validateDuplicate($patient, $data);
            $condition = PatientClinicalCondition::query()->create($this->payload($patient, $data, $actor));
            $this->audit('clinical_conditions.created', $condition, [], $this->safe($condition), $request);
            $this->timelineEvent($condition, 'Condição clínica registrada', $actor, $request);
            $this->timelineForAlerts($condition, $actor, $request);
            $this->notifyIfImportant($condition);

            return $condition->refresh();
        });
    }

    public function update(PatientClinicalCondition $condition, array $data, User $actor, ?Request $request = null): PatientClinicalCondition
    {
        return DB::transaction(function () use ($condition, $data, $actor, $request): PatientClinicalCondition {
            $old = $condition->only(array_keys($data));
            $condition->fill($data + ['updated_by' => $actor->id, 'last_reviewed_at' => now()])->save();
            $this->audit('clinical_conditions.updated', $condition, $old, $this->safe($condition), $request);
            $this->timelineEvent($condition, 'Condição clínica atualizada', $actor, $request);

            if (($old['severity'] ?? null) !== $condition->severity || ($old['requires_alert'] ?? null) !== $condition->requires_alert) {
                $this->audit('clinical_conditions.alert_or_severity_changed', $condition, $old, $this->safe($condition), $request);
                $this->timelineForAlerts($condition, $actor, $request);
                $this->notifyIfImportant($condition);
            }

            return $condition->refresh();
        });
    }

    public function activate(PatientClinicalCondition $condition, User $actor, ?Request $request = null): PatientClinicalCondition
    {
        $condition->forceFill(['status' => ClinicalConditionStatus::Active->value, 'resolved_at' => null, 'updated_by' => $actor->id])->save();
        $this->audit('clinical_conditions.activated', $condition, [], $this->safe($condition), $request);

        return $condition->refresh();
    }

    public function deactivate(PatientClinicalCondition $condition, User $actor, ?Request $request = null): PatientClinicalCondition
    {
        $condition->forceFill(['status' => ClinicalConditionStatus::Inactive->value, 'updated_by' => $actor->id])->save();
        $this->audit('clinical_conditions.deactivated', $condition, [], $this->safe($condition), $request);
        $this->timelineEvent($condition, 'Condição clínica inativada', $actor, $request);

        return $condition->refresh();
    }

    public function resolve(PatientClinicalCondition $condition, User $actor, ?Request $request = null): PatientClinicalCondition
    {
        $condition->forceFill([
            'status' => ClinicalConditionStatus::Resolved->value,
            'resolved_at' => now()->toDateString(),
            'requires_alert' => false,
            'requires_isolation' => false,
            'updated_by' => $actor->id,
        ])->save();
        $this->audit('clinical_conditions.resolved', $condition, [], $this->safe($condition), $request);
        $this->timelineEvent($condition, 'Condição clínica resolvida', $actor, $request);

        return $condition->refresh();
    }

    private function payload(Patient $patient, array $data, User $actor): array
    {
        $data['unit_id'] = $patient->unit_id;
        $data['patient_id'] = $patient->id;
        $data['created_by'] = $actor->id;
        $data['updated_by'] = $actor->id;
        $data['status'] ??= ClinicalConditionStatus::Active->value;
        $data['requires_alert'] = (bool) (($data['requires_alert'] ?? false) || ($data['severity'] ?? null) === ClinicalConditionSeverity::Critical->value || ($data['requires_isolation'] ?? false));
        $data['is_chronic'] = (bool) ($data['is_chronic'] ?? false);
        $data['is_contagious'] = (bool) ($data['is_contagious'] ?? false);
        $data['requires_isolation'] = (bool) ($data['requires_isolation'] ?? false);
        $data['under_treatment'] = array_key_exists('under_treatment', $data) ? (bool) $data['under_treatment'] : true;

        return $data;
    }

    private function validateDuplicate(Patient $patient, array $data): void
    {
        $exists = PatientClinicalCondition::query()
            ->where('patient_id', $patient->id)
            ->active()
            ->where('condition_type', $data['condition_type'] ?? null)
            ->whereRaw('lower(name) = ?', [mb_strtolower((string) ($data['name'] ?? ''))])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['name' => 'Já existe condição ativa semelhante para este paciente.']);
        }
    }

    private function timelineEvent(PatientClinicalCondition $condition, string $title, User $actor, ?Request $request): void
    {
        $this->timeline->automatic($condition->patient, [
            'event_type' => 'clinical_note',
            'category' => 'clinical',
            'title' => $title,
            'summary' => "{$condition->display_name} · {$condition->human_status} · {$condition->human_severity}",
            'severity' => $condition->severity === ClinicalConditionSeverity::Critical->value ? 'critical' : ($condition->requires_alert ? 'warning' : 'info'),
            'visibility' => 'restricted',
            'is_important' => $condition->requires_alert || $condition->requires_isolation || $condition->severity === ClinicalConditionSeverity::Critical->value,
            'metadata' => $this->meta($condition),
        ], $actor, $condition, $request);
    }

    private function timelineForAlerts(PatientClinicalCondition $condition, User $actor, ?Request $request): void
    {
        if ($condition->requires_isolation) {
            $this->timeline->automatic($condition->patient, [
                'event_type' => 'alert',
                'category' => 'clinical',
                'title' => 'Isolamento clínico ativado',
                'summary' => $condition->display_name,
                'severity' => 'critical',
                'visibility' => 'restricted',
                'is_important' => true,
                'metadata' => $this->meta($condition),
            ], $actor, $condition, $request);
        }
    }

    private function notifyIfImportant(PatientClinicalCondition $condition): void
    {
        if (! $condition->requires_alert && ! $condition->requires_isolation && $condition->severity !== ClinicalConditionSeverity::Critical->value) {
            return;
        }

        $this->notifications->notifyPermission('clinical_alerts.view', [
            'title' => $condition->requires_isolation ? 'Isolamento clínico ativado' : 'Condição clínica grave',
            'message' => "{$condition->patient->display_name}: {$condition->display_name}",
            'category' => 'clinical',
            'severity' => $condition->severity === ClinicalConditionSeverity::Critical->value || $condition->requires_isolation ? 'critical' : 'warning',
            'unit_id' => $condition->unit_id,
            'metadata' => $this->meta($condition),
            'action_url' => route('clinical.patients.conditions.show', [$condition->patient_id, $condition]),
            'action_label' => 'Ver condição',
        ]);
    }

    private function audit(string $event, PatientClinicalCondition $condition, array $old, array $new, ?Request $request): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $condition, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($condition), 'request' => $request]);
    }

    private function meta(PatientClinicalCondition $condition): array
    {
        return ['patient_id' => $condition->patient_id, 'condition_id' => $condition->id, 'severity' => $condition->severity, 'unit_id' => $condition->unit_id, 'condition_type' => $condition->condition_type];
    }

    private function safe(PatientClinicalCondition $condition): array
    {
        return $condition->only(['condition_type', 'name', 'status', 'severity', 'is_chronic', 'requires_alert', 'requires_isolation', 'cid10_code']);
    }
}
