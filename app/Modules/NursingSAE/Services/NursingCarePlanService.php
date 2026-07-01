<?php

namespace App\Modules\NursingSAE\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\NursingSAE\Models\NursingCarePlan;
use App\Modules\NursingSAE\Models\NursingSAERecord;

class NursingCarePlanService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(NursingSAERecord $record, array $data, User $user): NursingCarePlan
    {
        $plan = $record->carePlans()->create($data + ['responsible_id' => $data['responsible_id'] ?? $user->id]);
        $this->audit->success('nursing_sae.care_plan_created', $plan, ['record_id' => $record->id]);

        return $plan;
    }
}
