<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Enums\PrescriptionItemStatus;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MedicalPrescriptionItemService
{
    public function __construct(private readonly PrescriptionValidationService $validation, private readonly MedicalPrescriptionService $prescriptions, private readonly AuditLogger $auditLogger) {}

    public function create(MedicalPrescription $prescription, array $data, User $actor, ?Request $request = null): MedicalPrescriptionItem
    {
        $this->ensureEditable($prescription);
        $alerts = $this->validation->validateItem($prescription->patient, $data, $prescription);
        $item = $prescription->items()->create($data + $alerts + ['unit_id' => $prescription->unit_id, 'patient_id' => $prescription->patient_id, 'status' => PrescriptionItemStatus::Active->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->refreshAlerts($prescription, $actor);
        $this->auditLogger->log(['event' => 'medical_prescription_items.created', 'auditable' => $item, 'metadata' => $this->meta($item), 'request' => $request]);
        if ($item->has_clinical_alert) {
            $this->auditLogger->warning('medical_prescriptions.alert_identified', $prescription, $this->prescriptions->meta($prescription) + ['prescription_item_id' => $item->id], $request);
            $this->prescriptions->timelineEvent($prescription, 'Alerta clínico em prescrição', 'warning', $actor, $request);
        }

        return $item->refresh();
    }

    public function update(MedicalPrescriptionItem $item, array $data, User $actor, ?Request $request = null): MedicalPrescriptionItem
    {
        $this->ensureEditable($item->prescription);
        $alerts = $this->validation->validateItem($item->patient, $data + $item->toArray(), $item->prescription);
        $old = $item->only(array_keys($data));
        $item->fill($data + $alerts + ['updated_by' => $actor->id])->save();
        $this->refreshAlerts($item->prescription, $actor);
        $this->auditLogger->log(['event' => 'medical_prescription_items.updated', 'auditable' => $item, 'old_values' => $old, 'new_values' => $item->only(array_keys($data)), 'metadata' => $this->meta($item), 'request' => $request]);
        if ($item->has_clinical_alert) {
            $this->auditLogger->warning('medical_prescriptions.alert_identified', $item->prescription, $this->prescriptions->meta($item->prescription) + ['prescription_item_id' => $item->id], $request);
            $this->prescriptions->timelineEvent($item->prescription, 'Alerta clínico em prescrição', 'warning', $actor, $request);
        }

        return $item->refresh();
    }

    public function suspend(MedicalPrescriptionItem $item, string $reason, User $actor, ?Request $request = null): MedicalPrescriptionItem
    {
        $item->forceFill(['status' => PrescriptionItemStatus::Suspended->value, 'suspended_at' => now(), 'instructions' => trim(($item->instructions ?: '')."\nSuspenso: {$reason}"), 'updated_by' => $actor->id])->save();
        $this->prescriptions->timelineEvent($item->prescription, 'Item de prescrição suspenso', 'warning', $actor, $request);
        $this->auditLogger->log(['event' => 'medical_prescription_items.suspended', 'auditable' => $item, 'metadata' => $this->meta($item), 'request' => $request]);

        return $item->refresh();
    }

    public function cancel(MedicalPrescriptionItem $item, string $reason, User $actor, ?Request $request = null): MedicalPrescriptionItem
    {
        $item->forceFill(['status' => PrescriptionItemStatus::Cancelled->value, 'cancelled_at' => now(), 'instructions' => trim(($item->instructions ?: '')."\nCancelado: {$reason}"), 'updated_by' => $actor->id])->save();
        $this->auditLogger->log(['event' => 'medical_prescription_items.cancelled', 'auditable' => $item, 'metadata' => $this->meta($item), 'request' => $request]);

        return $item->refresh();
    }

    private function ensureEditable(MedicalPrescription $prescription): void
    {
        if ($prescription->status !== MedicalPrescriptionStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Prescrição não aceita novos itens neste status.']);
        }
    }

    private function refreshAlerts(MedicalPrescription $prescription, User $actor): void
    {
        $summary = app(PrescriptionSummaryService::class)->alertSummary($prescription);
        $prescription->forceFill(['has_alert' => filled($summary), 'alert_summary' => $summary, 'updated_by' => $actor->id])->save();
    }

    private function meta(MedicalPrescriptionItem $item): array
    {
        return ['patient_id' => $item->patient_id, 'prescription_id' => $item->prescription_id, 'prescription_item_id' => $item->id, 'unit_id' => $item->unit_id, 'status' => $item->status];
    }
}
