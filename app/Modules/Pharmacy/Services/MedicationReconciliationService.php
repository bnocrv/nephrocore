<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Pharmacy\Enums\MedicationReconciliationStatus;
use App\Modules\Pharmacy\Models\PharmacyMedicationReconciliation;
use Illuminate\Http\Request;

class MedicationReconciliationService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly PatientTimelineService $timeline) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PharmacyMedicationReconciliation
    {
        $record = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();
        $m = PharmacyMedicationReconciliation::query()->create($data + ['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'medical_record_id' => $record?->id, 'status' => MedicationReconciliationStatus::Draft->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('pharmacy.reconciliation_created', $m, $this->meta($m), $request);

        return $m->refresh();
    }

    public function update(PharmacyMedicationReconciliation $m, array $data, User $actor, ?Request $request = null): PharmacyMedicationReconciliation
    {
        $m->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->info('pharmacy.reconciliation_updated', $m, $this->meta($m), $request);

        return $m->refresh();
    }

    public function complete(PharmacyMedicationReconciliation $m, User $actor, ?Request $request = null): PharmacyMedicationReconciliation
    {
        $m->forceFill(['status' => MedicationReconciliationStatus::Completed->value, 'reconciled_at' => now(), 'reconciled_by' => $actor->id, 'updated_by' => $actor->id])->save();
        MedicalRecordEntry::query()->create(['unit_id' => $m->unit_id, 'patient_id' => $m->patient_id, 'medical_record_id' => $m->medical_record_id, 'category' => 'pharmacy', 'entry_type' => 'medication_reconciliation', 'title' => 'Conciliação medicamentosa concluída', 'content' => trim("Medicamentos domiciliares:\n{$m->home_medications}\n\nMedicamentos atuais:\n{$m->current_medications}\n\nDivergências:\n{$m->discrepancies}\n\nCondutas:\n{$m->actions_taken}"), 'status' => 'finalized', 'is_signed' => false, 'recorded_at' => now(), 'metadata' => $this->meta($m), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->timeline->automatic($m->patient, ['event_type' => 'medication_reconciliation', 'category' => 'medical_record', 'title' => 'Conciliação medicamentosa concluída', 'summary' => $m->discrepancies ?: 'Sem divergências relevantes', 'severity' => filled($m->discrepancies) ? 'warning' : 'info', 'visibility' => 'restricted', 'metadata' => $this->meta($m)], $actor, $m, $request);
        if (filled($m->discrepancies)) {
            $this->notifications->notifyPermission('medication_reconciliations.view', ['title' => 'Divergência na conciliação', 'message' => $m->patient->display_name, 'category' => 'clinical', 'severity' => 'warning', 'unit_id' => $m->unit_id, 'metadata' => $this->meta($m)]);
        }$this->audit->success('pharmacy.reconciliation_completed', $m, $this->meta($m), $request);

        return $m->refresh();
    }

    private function meta(PharmacyMedicationReconciliation $m): array
    {
        return ['patient_id' => $m->patient_id, 'reconciliation_id' => $m->id, 'medical_record_id' => $m->medical_record_id, 'unit_id' => $m->unit_id, 'status' => $m->status?->value];
    }
}
