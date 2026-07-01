<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\NursingSAE\Models\NursingRiskAssessment;
use App\Modules\NursingSAE\Models\NursingSAERecord;

class NursingRiskAssessmentService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(NursingSAERecord $record, array $data, User $user): NursingRiskAssessment
    {
        $risk = $record->riskAssessments()->create($data + ['details_json' => $data['details_json'] ?? [], 'assessed_by' => $user->id, 'assessed_at' => $data['assessed_at'] ?? now()]);
        $this->audit->warning('nursing_sae.risk_assessed', $risk, ['record_id' => $record->id, 'classification' => $risk->classification]);
        if ($risk->classification === 'critical') {
            $this->notifications->notifyPermission('nursing_sae.dashboard', ['category' => 'clinical', 'severity' => 'critical', 'title' => 'Risco crítico SAE', 'message' => "Risco crítico registrado na SAE #{$record->id}", 'unit_id' => $record->unit_id, 'dedupe_key' => "nursing-risk-{$risk->id}"]);
        }

        return $risk;
    }
}
