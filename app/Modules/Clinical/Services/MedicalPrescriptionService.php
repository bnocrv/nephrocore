<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Enums\MedicalPrescriptionType;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Services\DigitalSignatureService;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalPrescriptionService
{
    public function __construct(private readonly AuditLogger $auditLogger, private readonly PatientTimelineService $timeline, private readonly NotificationService $notifications) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): MedicalPrescription
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): MedicalPrescription {
            $record = $this->openMedicalRecordFor($patient);
            $prescription = MedicalPrescription::query()->create($this->payload($patient, $record, $data, $actor));
            $this->audit('medical_prescriptions.created', $prescription, [], $this->safe($prescription), $request);
            $this->timelineEvent($prescription, 'Prescrição médica criada', 'info', $actor, $request);

            return $prescription->refresh();
        });
    }

    public function update(MedicalPrescription $prescription, array $data, User $actor, ?Request $request = null): MedicalPrescription
    {
        app(DigitalSignatureService::class)->ensureNotSigned($prescription);

        if (! $prescription->can_be_edited) {
            $this->auditLogger->blocked('medical_prescriptions.update_blocked', $prescription, $this->meta($prescription), $request);
            throw ValidationException::withMessages(['status' => 'Prescrição finalizada não pode ser editada diretamente.']);
        }
        $old = $prescription->only(array_keys($data));
        $prescription->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit('medical_prescriptions.updated', $prescription, $old, $this->safe($prescription), $request);

        return $prescription->refresh();
    }

    public function suspend(MedicalPrescription $prescription, string $reason, User $actor, ?Request $request = null): MedicalPrescription
    {
        app(DigitalSignatureService::class)->ensureNotSigned($prescription);

        $prescription->forceFill(['status' => MedicalPrescriptionStatus::Suspended->value, 'suspended_at' => now(), 'suspended_by' => $actor->id, 'clinical_notes' => trim(($prescription->clinical_notes ?: '')."\nSuspensão: {$reason}"), 'updated_by' => $actor->id])->save();
        $this->audit('medical_prescriptions.suspended', $prescription, [], $this->safe($prescription), $request);
        $this->timelineEvent($prescription, 'Prescrição médica suspensa', 'warning', $actor, $request);
        $this->notifications->notifyPermission('medical_prescriptions.view', ['title' => 'Prescrição suspensa', 'message' => $prescription->patient->display_name, 'category' => 'clinical', 'severity' => 'warning', 'unit_id' => $prescription->unit_id, 'metadata' => $this->meta($prescription), 'action_url' => route('clinical.patients.medical-record.prescriptions.show', [$prescription->patient_id, $prescription])]);

        return $prescription->refresh();
    }

    public function cancel(MedicalPrescription $prescription, string $reason, User $actor, ?Request $request = null): MedicalPrescription
    {
        app(DigitalSignatureService::class)->ensureNotSigned($prescription);

        $prescription->forceFill(['status' => MedicalPrescriptionStatus::Cancelled->value, 'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'clinical_notes' => trim(($prescription->clinical_notes ?: '')."\nCancelamento: {$reason}"), 'updated_by' => $actor->id])->save();
        $this->audit('medical_prescriptions.cancelled', $prescription, [], $this->safe($prescription), $request);
        $this->timelineEvent($prescription, 'Prescrição médica cancelada', 'warning', $actor, $request);
        $this->notifications->notifyPermission('medical_prescriptions.view', ['title' => 'Prescrição cancelada', 'message' => $prescription->patient->display_name, 'category' => 'clinical', 'severity' => 'warning', 'unit_id' => $prescription->unit_id, 'metadata' => $this->meta($prescription), 'action_url' => route('clinical.patients.medical-record.prescriptions.show', [$prescription->patient_id, $prescription])]);

        return $prescription->refresh();
    }

    public function openMedicalRecordFor(Patient $patient): ElectronicMedicalRecord
    {
        $latest = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();
        if ($latest && $latest->status !== 'open') {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário bloqueado ou fechado não aceita prescrição.']);
        }

        return $latest ?: ElectronicMedicalRecord::query()->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'record_number' => $patient->medical_record_number ?: $patient->registration_number, 'status' => 'open', 'opened_at' => now()]);
    }

    public function audit(string $event, MedicalPrescription $prescription, array $old = [], array $new = [], ?Request $request = null): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $prescription, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($prescription), 'request' => $request]);
    }

    public function timelineEvent(MedicalPrescription $prescription, string $title, string $severity, User $actor, ?Request $request = null): void
    {
        $this->timeline->automatic($prescription->patient, ['event_type' => 'prescription_preparation', 'category' => 'medical_record', 'title' => $title, 'summary' => $prescription->title ?: $prescription->prescription_number, 'severity' => $severity, 'visibility' => 'restricted', 'is_important' => $prescription->is_important || $prescription->has_alert, 'metadata' => $this->meta($prescription)], $actor, $prescription, $request);
    }

    public function meta(MedicalPrescription $p): array
    {
        return ['patient_id' => $p->patient_id, 'prescription_id' => $p->id, 'medical_record_id' => $p->medical_record_id, 'unit_id' => $p->unit_id, 'status' => $p->status];
    }

    public function safe(MedicalPrescription $p): array
    {
        return $p->only(['prescription_number', 'title', 'status', 'prescription_type', 'prescribed_at', 'starts_at', 'ends_at', 'is_important', 'has_alert']);
    }

    private function payload(Patient $patient, ElectronicMedicalRecord $record, array $data, User $actor): array
    {
        return $data + ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'medical_record_id' => $record->id, 'prescription_number' => $data['prescription_number'] ?? $this->nextNumber($patient), 'status' => MedicalPrescriptionStatus::Draft->value, 'prescription_type' => $data['prescription_type'] ?? MedicalPrescriptionType::Medication->value, 'prescribed_at' => $data['prescribed_at'] ?? now(), 'created_by' => $actor->id, 'updated_by' => $actor->id];
    }

    private function nextNumber(Patient $patient): string
    {
        return 'RX-'.now()->format('Ymd').'-'.str_pad((string) (MedicalPrescription::query()->where('patient_id', $patient->id)->withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
