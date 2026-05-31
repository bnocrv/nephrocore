<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientAllergy;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientAllergyService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
        private readonly PatientTimelineService $timeline,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientAllergy
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientAllergy {
            $this->validateDuplicate($patient, $data);
            $data['requires_alert'] = (bool) (($data['requires_alert'] ?? true) || ($data['severity'] ?? null) === AllergySeverity::Anaphylactic->value);
            $allergy = PatientAllergy::query()->create($data + ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $this->audit('patient_allergies.created', $allergy, [], $this->safe($allergy), $request);
            $this->timelineEvent($allergy, $allergy->severity === AllergySeverity::Anaphylactic->value ? 'Alergia crítica registrada' : 'Alergia registrada', $actor, $request);
            $this->notifyIfCritical($allergy);

            return $allergy->refresh();
        });
    }

    public function update(PatientAllergy $allergy, array $data, User $actor, ?Request $request = null): PatientAllergy
    {
        $old = $allergy->only(array_keys($data));
        if (($data['severity'] ?? null) === AllergySeverity::Anaphylactic->value) {
            $data['requires_alert'] = true;
        }
        $allergy->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit('patient_allergies.updated', $allergy, $old, $this->safe($allergy), $request);
        $this->timelineEvent($allergy, 'Alergia atualizada', $actor, $request);
        $this->notifyIfCritical($allergy);

        return $allergy->refresh();
    }

    public function deactivate(PatientAllergy $allergy, User $actor, ?Request $request = null): PatientAllergy
    {
        $allergy->forceFill(['active' => false, 'requires_alert' => false, 'updated_by' => $actor->id])->save();
        $this->audit('patient_allergies.deactivated', $allergy, [], $this->safe($allergy), $request);
        $this->timelineEvent($allergy, 'Alergia inativada', $actor, $request);

        return $allergy->refresh();
    }

    private function validateDuplicate(Patient $patient, array $data): void
    {
        $exists = PatientAllergy::query()->where('patient_id', $patient->id)->active()
            ->where('allergy_type', $data['allergy_type'] ?? null)
            ->whereRaw('lower(allergen) = ?', [mb_strtolower((string) ($data['allergen'] ?? ''))])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['allergen' => 'Já existe alergia ativa semelhante para este paciente.']);
        }
    }

    private function timelineEvent(PatientAllergy $allergy, string $title, User $actor, ?Request $request): void
    {
        $this->timeline->automatic($allergy->patient, [
            'event_type' => 'alert',
            'category' => 'clinical',
            'title' => $title,
            'summary' => "{$allergy->display_name} · {$allergy->human_severity}",
            'severity' => $allergy->severity === AllergySeverity::Anaphylactic->value ? 'critical' : ($allergy->requires_alert ? 'warning' : 'info'),
            'visibility' => 'restricted',
            'is_important' => $allergy->requires_alert,
            'metadata' => $this->meta($allergy),
        ], $actor, $allergy, $request);
    }

    private function notifyIfCritical(PatientAllergy $allergy): void
    {
        if (! $allergy->requires_alert && $allergy->severity !== AllergySeverity::Anaphylactic->value) {
            return;
        }

        $this->notifications->notifyPermission('clinical_alerts.view', [
            'title' => $allergy->severity === AllergySeverity::Anaphylactic->value ? 'Alergia anafilática' : 'Alergia com alerta',
            'message' => "{$allergy->patient->display_name}: {$allergy->display_name}",
            'category' => 'clinical',
            'severity' => $allergy->severity === AllergySeverity::Anaphylactic->value ? 'critical' : 'warning',
            'unit_id' => $allergy->unit_id,
            'metadata' => $this->meta($allergy),
            'action_url' => route('clinical.patients.allergies.show', [$allergy->patient_id, $allergy]),
            'action_label' => 'Ver alergia',
        ]);
    }

    private function audit(string $event, PatientAllergy $allergy, array $old, array $new, ?Request $request): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $allergy, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($allergy), 'request' => $request]);
    }

    private function meta(PatientAllergy $allergy): array
    {
        return ['patient_id' => $allergy->patient_id, 'allergy_id' => $allergy->id, 'severity' => $allergy->severity, 'unit_id' => $allergy->unit_id, 'allergy_type' => $allergy->allergy_type];
    }

    private function safe(PatientAllergy $allergy): array
    {
        return $allergy->only(['allergy_type', 'allergen', 'severity', 'active', 'confirmed', 'requires_alert']);
    }
}
