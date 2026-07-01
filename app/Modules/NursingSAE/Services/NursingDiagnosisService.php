<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingDiagnosis;
use App\Modules\NursingSAE\Models\NursingSAERecord;

class NursingDiagnosisService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(NursingSAERecord $record, array $data, User $user): NursingDiagnosis
    {
        $diagnosis = $record->diagnoses()->create($data);
        $this->audit->success('nursing_sae.diagnosis_created', $diagnosis, ['record_id' => $record->id, 'user_id' => $user->id]);

        return $diagnosis;
    }
}
