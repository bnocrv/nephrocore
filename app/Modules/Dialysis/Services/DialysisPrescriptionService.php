<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Models\DialysisPrescription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DialysisPrescriptionService
{
    public function __construct(
        private readonly DialysisPrescriptionValidationService $validation,
        private readonly AuditLogger $audit,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): DialysisPrescription
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): DialysisPrescription {
            $this->validation->patient($patient);
            $record = $this->openMedicalRecordFor($patient);
            $alerts = $this->validation->parameterAlerts($data);
            $prescription = DialysisPrescription::query()->create($data + [
                'unit_id' => $patient->unit_id,
                'patient_id' => $patient->id,
                'medical_record_id' => $record->id,
                'prescription_number' => $data['prescription_number'] ?? $this->nextNumber($patient),
                'status' => DialysisPrescriptionStatus::Draft->value,
                'prescribed_at' => $data['prescribed_at'] ?? now(),
                'valid_from' => $data['valid_from'] ?? today(),
                'requires_medical_review' => (bool) ($data['requires_medical_review'] ?? $alerts !== []),
                'metadata' => array_merge($data['metadata'] ?? [], ['parameter_alerts' => $alerts]),
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->audit('dialysis_prescription.created', $prescription, [], $request);
            $this->timelineEvent($prescription, 'Prescrição dialítica criada', 'info', $actor, $request);
            $this->notifyAlerts($prescription, $alerts);

            return $prescription->refresh();
        });
    }

    public function update(DialysisPrescription $prescription, array $data, User $actor, ?Request $request = null): DialysisPrescription
    {
        if ($prescription->status !== DialysisPrescriptionStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Prescrição finalizada ou ativa não pode ser editada diretamente. Crie uma nova versão.']);
        }

        $old = $prescription->only(array_keys($data));
        $alerts = $this->validation->parameterAlerts($data + $prescription->toArray());
        $prescription->fill($data + [
            'requires_medical_review' => (bool) ($data['requires_medical_review'] ?? $alerts !== []),
            'metadata' => array_merge($prescription->metadata ?? [], $data['metadata'] ?? [], ['parameter_alerts' => $alerts]),
            'updated_by' => $actor->id,
        ])->save();
        $this->audit('dialysis_prescription.updated', $prescription, $old, $request);
        $this->notifyAlerts($prescription, $alerts);

        return $prescription->refresh();
    }

    public function cancel(DialysisPrescription $prescription, string $reason, User $actor, ?Request $request = null): DialysisPrescription
    {
        $prescription->forceFill(['status' => DialysisPrescriptionStatus::Cancelled->value, 'is_current' => false, 'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'cancellation_reason' => $reason, 'updated_by' => $actor->id])->save();
        $this->audit('dialysis_prescription.cancelled', $prescription, [], $request);
        $this->timelineEvent($prescription, 'Prescrição dialítica cancelada', 'warning', $actor, $request);

        return $prescription->refresh();
    }

    public function suspend(DialysisPrescription $prescription, User $actor, ?Request $request = null): DialysisPrescription
    {
        $prescription->forceFill(['status' => DialysisPrescriptionStatus::Suspended->value, 'is_current' => false, 'updated_by' => $actor->id])->save();
        $this->audit('dialysis_prescription.suspended', $prescription, [], $request);

        return $prescription->refresh();
    }

    public function setCurrent(DialysisPrescription $prescription, User $actor, ?Request $request = null): void
    {
        DialysisPrescription::query()->where('patient_id', $prescription->patient_id)->whereKeyNot($prescription->id)->where('is_current', true)->update(['is_current' => false, 'status' => DialysisPrescriptionStatus::Replaced->value, 'updated_by' => $actor->id]);
        $prescription->forceFill(['is_current' => true, 'status' => DialysisPrescriptionStatus::Active->value, 'updated_by' => $actor->id])->save();
        $this->timelineEvent($prescription, 'Prescrição dialítica ativada', 'info', $actor, $request);
    }

    public function openMedicalRecordFor(Patient $patient): ElectronicMedicalRecord
    {
        $record = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();
        if ($record && ! $record->isOpen()) {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário fechado não aceita nova prescrição dialítica.']);
        }

        return $record ?: ElectronicMedicalRecord::query()->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'record_number' => $patient->medical_record_number ?: $patient->registration_number, 'status' => 'open', 'opened_at' => now(), 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
    }

    public function audit(string $event, DialysisPrescription $prescription, array $old = [], ?Request $request = null): void
    {
        $this->audit->log(['event' => $event, 'auditable' => $prescription, 'old_values' => $old, 'new_values' => $prescription->only(['status', 'version', 'is_current', 'requires_medical_review']), 'metadata' => $this->meta($prescription), 'request' => $request]);
    }

    public function timelineEvent(DialysisPrescription $prescription, string $title, string $severity, User $actor, ?Request $request = null): void
    {
        $this->timeline->automatic($prescription->patient, ['event_type' => 'dialysis_preparation', 'category' => 'medical_record', 'title' => $title, 'summary' => "{$prescription->prescription_number} · v{$prescription->version} · {$prescription->prescription_summary}", 'severity' => $severity, 'visibility' => 'restricted', 'is_important' => $severity !== 'info', 'metadata' => $this->meta($prescription)], $actor, $prescription, $request);
    }

    public function meta(DialysisPrescription $prescription): array
    {
        return ['patient_id' => $prescription->patient_id, 'unit_id' => $prescription->unit_id, 'dialysis_prescription_id' => $prescription->id, 'status' => $prescription->status, 'version' => $prescription->version];
    }

    private function notifyAlerts(DialysisPrescription $prescription, array $alerts): void
    {
        if ($alerts === []) {
            return;
        }
        $this->notifications->notifyPermission('dialysis_prescriptions.finalize', ['title' => 'Parâmetros dialíticos exigem revisão', 'message' => $prescription->patient->display_name.' · '.$prescription->prescription_number, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $prescription->unit_id, 'metadata' => $this->meta($prescription) + ['alerts' => $alerts]]);
        $this->audit->warning('dialysis_prescription.parameter_alert', $prescription, $this->meta($prescription) + ['alerts' => $alerts]);
    }

    private function nextNumber(Patient $patient): string
    {
        return 'DP-'.now()->format('Ymd').'-'.str_pad((string) (DialysisPrescription::query()->where('patient_id', $patient->id)->withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
