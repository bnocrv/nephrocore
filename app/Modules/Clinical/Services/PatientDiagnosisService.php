<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\DiagnosisSeverity;
use App\Modules\Clinical\Enums\DiagnosisStatus;
use App\Modules\Clinical\Enums\DiagnosisType;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDiagnosis;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientDiagnosisService
{
    public function __construct(
        private readonly PatientDiagnosisValidationService $validation,
        private readonly AuditLogger $auditLogger,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientDiagnosis
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientDiagnosis {
            $record = $this->openMedicalRecordFor($patient);
            $data = $this->validation->normalize($patient, $this->payload($patient, $record, $data, $actor));
            $diagnosis = PatientDiagnosis::query()->create($data);
            $this->audit('diagnoses.created', $diagnosis, [], $this->safe($diagnosis), $request);
            $this->timelineEvent($diagnosis, 'Diagnóstico registrado', $actor, $request);
            $this->importantSideEffects($diagnosis, $actor, $request);

            return $diagnosis->refresh();
        });
    }

    public function update(PatientDiagnosis $diagnosis, array $data, User $actor, ?Request $request = null): PatientDiagnosis
    {
        return DB::transaction(function () use ($diagnosis, $data, $actor, $request): PatientDiagnosis {
            $data = $this->validation->normalize($diagnosis->patient, $data, $diagnosis);
            $old = $diagnosis->only(array_keys($data));
            $diagnosis->fill($data + ['updated_by' => $actor->id, 'last_reviewed_at' => now()])->save();
            $this->audit('diagnoses.updated', $diagnosis, $old, $this->safe($diagnosis), $request);
            $this->timelineEvent($diagnosis, 'Diagnóstico atualizado', $actor, $request);
            $this->importantSideEffects($diagnosis, $actor, $request);

            return $diagnosis->refresh();
        });
    }

    public function confirm(PatientDiagnosis $diagnosis, User $actor, ?Request $request = null): PatientDiagnosis
    {
        return $this->transition($diagnosis, ['status' => DiagnosisStatus::Confirmed->value, 'confirmed_at' => now()], 'diagnoses.confirmed', 'Diagnóstico confirmado', $actor, $request);
    }

    public function ruleOut(PatientDiagnosis $diagnosis, User $actor, ?Request $request = null): PatientDiagnosis
    {
        return $this->transition($diagnosis, ['status' => DiagnosisStatus::RuledOut->value, 'ruled_out_at' => now(), 'is_primary' => false, 'requires_alert' => false], 'diagnoses.ruled_out', 'Diagnóstico descartado', $actor, $request);
    }

    public function resolve(PatientDiagnosis $diagnosis, User $actor, ?Request $request = null): PatientDiagnosis
    {
        return $this->transition($diagnosis, ['status' => DiagnosisStatus::Resolved->value, 'resolved_at' => now(), 'is_primary' => false, 'requires_alert' => false], 'diagnoses.resolved', 'Diagnóstico resolvido', $actor, $request);
    }

    public function setPrimary(PatientDiagnosis $diagnosis, User $actor, ?Request $request = null): PatientDiagnosis
    {
        if (in_array($diagnosis->status, [DiagnosisStatus::RuledOut->value, DiagnosisStatus::Resolved->value, DiagnosisStatus::Inactive->value], true)) {
            throw ValidationException::withMessages(['is_primary' => 'Diagnóstico descartado, resolvido ou inativo não pode ser principal.']);
        }

        return DB::transaction(function () use ($diagnosis, $actor, $request): PatientDiagnosis {
            PatientDiagnosis::query()
                ->where('patient_id', $diagnosis->patient_id)
                ->whereKeyNot($diagnosis->id)
                ->where('is_primary', true)
                ->update(['is_primary' => false, 'updated_by' => $actor->id, 'updated_at' => now()]);

            $diagnosis->forceFill(['is_primary' => true, 'diagnosis_type' => DiagnosisType::Main->value, 'updated_by' => $actor->id, 'last_reviewed_at' => now()])->save();
            $this->audit('diagnoses.primary_changed', $diagnosis, [], $this->safe($diagnosis), $request);
            $this->timelineEvent($diagnosis, 'Diagnóstico principal alterado', $actor, $request);
            $this->notifications->notifyPermission('diagnoses.view', ['title' => 'Diagnóstico principal alterado', 'message' => "{$diagnosis->patient->display_name}: {$diagnosis->display_diagnosis}", 'category' => 'clinical', 'severity' => 'info', 'unit_id' => $diagnosis->unit_id, 'metadata' => $this->meta($diagnosis), 'action_url' => route('clinical.patients.diagnoses.show', [$diagnosis->patient_id, $diagnosis])]);

            return $diagnosis->refresh();
        });
    }

    public function openMedicalRecordFor(Patient $patient): ElectronicMedicalRecord
    {
        $latest = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();
        if ($latest && $latest->status !== 'open') {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário bloqueado ou fechado não aceita diagnóstico.']);
        }

        return $latest ?: ElectronicMedicalRecord::query()->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'record_number' => $patient->medical_record_number ?: $patient->registration_number, 'status' => 'open', 'opened_at' => now()]);
    }

    private function transition(PatientDiagnosis $diagnosis, array $changes, string $event, string $title, User $actor, ?Request $request): PatientDiagnosis
    {
        $old = $diagnosis->only(array_keys($changes));
        $diagnosis->forceFill($changes + ['updated_by' => $actor->id, 'last_reviewed_at' => now()])->save();
        $this->audit($event, $diagnosis, $old, $this->safe($diagnosis), $request);
        $this->timelineEvent($diagnosis, $title, $actor, $request);
        $this->importantSideEffects($diagnosis, $actor, $request);

        return $diagnosis->refresh();
    }

    private function payload(Patient $patient, ElectronicMedicalRecord $record, array $data, User $actor): array
    {
        $data['unit_id'] = $patient->unit_id;
        $data['patient_id'] = $patient->id;
        $data['medical_record_id'] ??= $record->id;
        $data['diagnosis_type'] ??= ($data['is_primary'] ?? false) ? DiagnosisType::Main->value : DiagnosisType::Secondary->value;
        $data['status'] ??= DiagnosisStatus::Suspected->value;
        $data['diagnosed_at'] ??= now()->toDateString();
        $data['is_primary'] = (bool) ($data['is_primary'] ?? false);
        $data['is_main_nephrology_diagnosis'] = (bool) ($data['is_main_nephrology_diagnosis'] ?? $data['diagnosis_type'] === DiagnosisType::NephrologyBase->value);
        $data['requires_follow_up'] = (bool) ($data['requires_follow_up'] ?? false);
        $data['requires_alert'] = (bool) (($data['requires_alert'] ?? false) || ($data['severity'] ?? null) === DiagnosisSeverity::Critical->value);
        $data['created_by'] = $actor->id;
        $data['updated_by'] = $actor->id;

        return $data;
    }

    private function importantSideEffects(PatientDiagnosis $diagnosis, User $actor, ?Request $request): void
    {
        if ($diagnosis->severity === DiagnosisSeverity::Critical->value || $diagnosis->requires_alert) {
            $this->timelineEvent($diagnosis, 'Diagnóstico crítico registrado', $actor, $request, 'critical');
        }

        if ($diagnosis->status === DiagnosisStatus::Confirmed->value && ($diagnosis->severity === DiagnosisSeverity::Critical->value || $diagnosis->requires_alert)) {
            $this->notifications->notifyPermission('diagnoses.view', ['title' => 'Diagnóstico crítico confirmado', 'message' => "{$diagnosis->patient->display_name}: {$diagnosis->display_diagnosis}", 'category' => 'clinical', 'severity' => 'critical', 'unit_id' => $diagnosis->unit_id, 'metadata' => $this->meta($diagnosis), 'action_url' => route('clinical.patients.diagnoses.show', [$diagnosis->patient_id, $diagnosis])]);
        } elseif ($diagnosis->diagnosis_type === DiagnosisType::Hypothesis->value && $diagnosis->severity === DiagnosisSeverity::Critical->value) {
            $this->notifications->notifyPermission('diagnoses.view', ['title' => 'Hipótese crítica aberta', 'message' => "{$diagnosis->patient->display_name}: {$diagnosis->display_diagnosis}", 'category' => 'clinical', 'severity' => 'warning', 'unit_id' => $diagnosis->unit_id, 'metadata' => $this->meta($diagnosis)]);
        } elseif ($diagnosis->is_main_nephrology_diagnosis) {
            $this->notifications->notifyPermission('diagnoses.view', ['title' => 'Diagnóstico nefrológico base definido', 'message' => "{$diagnosis->patient->display_name}: {$diagnosis->display_diagnosis}", 'category' => 'clinical', 'severity' => 'info', 'unit_id' => $diagnosis->unit_id, 'metadata' => $this->meta($diagnosis)]);
        }
    }

    public function timelineEvent(PatientDiagnosis $diagnosis, string $title, User $actor, ?Request $request, ?string $severity = null): void
    {
        $this->timeline->automatic($diagnosis->patient, ['event_type' => 'diagnosis', 'category' => 'clinical', 'title' => $title, 'summary' => "{$diagnosis->display_diagnosis} · {$diagnosis->human_status} · {$diagnosis->human_severity}", 'severity' => $severity ?: ($diagnosis->requires_alert ? 'warning' : 'info'), 'visibility' => 'restricted', 'is_important' => $diagnosis->requires_alert || $diagnosis->is_primary || $diagnosis->is_main_nephrology_diagnosis, 'metadata' => $this->meta($diagnosis)], $actor, $diagnosis, $request);
    }

    public function audit(string $event, PatientDiagnosis $diagnosis, array $old, array $new, ?Request $request): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $diagnosis, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($diagnosis), 'request' => $request]);
    }

    public function meta(PatientDiagnosis $diagnosis): array
    {
        return ['patient_id' => $diagnosis->patient_id, 'diagnosis_id' => $diagnosis->id, 'code_system' => $diagnosis->code_system, 'code' => $diagnosis->code, 'status' => $diagnosis->status, 'severity' => $diagnosis->severity, 'unit_id' => $diagnosis->unit_id];
    }

    public function safe(PatientDiagnosis $diagnosis): array
    {
        return $diagnosis->only(['code_system', 'code', 'diagnosis_name', 'diagnosis_type', 'status', 'severity', 'chronicity', 'is_primary', 'is_main_nephrology_diagnosis', 'requires_alert']);
    }
}
