<?php

namespace App\Modules\ClinicalProtocols\Services;

use App\Models\User;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\Compliance\Services\AuditLogger;

class ClinicalProtocolApprovalService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function approve(ClinicalProtocolExecution $execution, User $user, ?string $justification = null): ClinicalProtocolExecution
    {
        $execution->forceFill([
            'status' => ClinicalProtocolExecutionStatus::Approved->value,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'justification' => $justification ?: $execution->justification,
        ])->save();

        $this->audit->success('clinical_protocols.recommendation_approved', $execution, [
            'approved_by' => $user->id,
            'justification' => $justification,
            'prescription_auto_changed' => false,
        ]);

        return $execution->refresh();
    }

    public function reject(ClinicalProtocolExecution $execution, User $user, string $justification): ClinicalProtocolExecution
    {
        $execution->forceFill([
            'status' => ClinicalProtocolExecutionStatus::Rejected->value,
            'approved_by' => $user->id,
            'approved_at' => now(),
            'justification' => $justification,
        ])->save();

        $this->audit->warning('clinical_protocols.recommendation_rejected', $execution, [
            'rejected_by' => $user->id,
            'justification' => $justification,
            'prescription_auto_changed' => false,
        ]);

        return $execution->refresh();
    }
}
