<?php

namespace App\Modules\Billing\Services;

use App\Models\User;
use App\Modules\Billing\Models\InsurancePlan;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;

class InsurancePlanService
{
    public function __construct(private readonly AuditLogger $auditLogger, private readonly NotificationService $notifications) {}

    public function create(array $data, User $actor): InsurancePlan
    {
        $plan = InsurancePlan::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->auditLogger->success('insurance.plan_created', $plan, ['plan_id' => $plan->id, 'provider_id' => $plan->insurance_provider_id, 'unit_id' => $plan->unit_id]);

        return $plan;
    }

    public function update(InsurancePlan $plan, array $data, User $actor): InsurancePlan
    {
        $old = $plan->only(array_keys($data));
        $plan->fill($data + ['updated_by' => $actor->id])->save();
        $this->auditLogger->forModel($plan, 'insurance.plan_updated', $old, $plan->fresh()->only(array_keys($old)));

        return $plan->refresh();
    }

    public function setActive(InsurancePlan $plan, bool $active, User $actor): InsurancePlan
    {
        $plan->forceFill(['active' => $active, 'updated_by' => $actor->id])->save();
        $this->auditLogger->success($active ? 'insurance.plan_activated' : 'insurance.plan_deactivated', $plan, ['plan_id' => $plan->id]);
        if (! $active) {
            $this->notifications->notifyPermission('patient_insurances.view', [
                'title' => 'Plano inativo',
                'message' => "O plano {$plan->name} foi desativado.",
                'category' => 'billing',
                'severity' => 'warning',
                'unit_id' => $plan->unit_id,
                'metadata' => ['plan_id' => $plan->id, 'provider_id' => $plan->insurance_provider_id],
            ]);
        }

        return $plan->refresh();
    }
}
