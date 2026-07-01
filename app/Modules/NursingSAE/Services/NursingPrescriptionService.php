<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Enums\NursingInterventionCheckStatus;
use App\Modules\NursingSAE\Models\NursingInterventionCheck;
use App\Modules\NursingSAE\Models\NursingPrescription;
use App\Modules\NursingSAE\Models\NursingSAERecord;
use Illuminate\Validation\ValidationException;

class NursingPrescriptionService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(NursingSAERecord $record, array $data, User $user): NursingPrescription
    {
        $p = $record->prescriptions()->create($data + ['prescribed_by' => $user->id, 'starts_at' => $data['starts_at'] ?? now()]);
        $this->audit->success('nursing_sae.prescription_created', $p, ['record_id' => $record->id]);

        return $p;
    }

    public function check(NursingPrescription $prescription, array $data, User $user): NursingInterventionCheck
    {
        $status = $data['status'];
        if (in_array($status, [NursingInterventionCheckStatus::NotDone->value, NursingInterventionCheckStatus::Postponed->value, NursingInterventionCheckStatus::Refused->value], true) && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages(['notes' => 'Justificativa obrigatória quando intervenção não é realizada.']);
        } $check = $prescription->checks()->create(['checked_by' => $user->id, 'checked_at' => $data['checked_at'] ?? now(), 'status' => $status, 'notes' => $data['notes'] ?? null]);
        $this->audit->success('nursing_sae.intervention_checked', $check, ['prescription_id' => $prescription->id]);

        return $check;
    }
}
