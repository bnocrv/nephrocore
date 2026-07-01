<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Billing\Models\InsurancePlan;

class InsurancePlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('insurance_plans.view');
    }

    public function view(User $user, InsurancePlan $plan): bool
    {
        return $user->hasPermission('insurance_plans.view') && $this->unit($user, $plan->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('insurance_plans.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, InsurancePlan $plan): bool
    {
        return $user->hasPermission('insurance_plans.update') && ! $user->hasRole('auditor') && $this->unit($user, $plan->unit_id);
    }

    public function delete(User $user, InsurancePlan $plan): bool
    {
        return $user->hasPermission('insurance_plans.delete') && $user->hasRole('billing');
    }

    private function unit(User $user, ?int $unitId): bool
    {
        return $user->isMaster() || ! $unitId || (int) session('current_unit_id') === $unitId;
    }
}
