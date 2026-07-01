<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Billing\Models\InsuranceProvider;

class InsuranceProviderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('insurance_providers.view');
    }

    public function view(User $user, InsuranceProvider $provider): bool
    {
        return $user->hasPermission('insurance_providers.view') && $this->unit($user, $provider->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('insurance_providers.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, InsuranceProvider $provider): bool
    {
        return $user->hasPermission('insurance_providers.update') && ! $user->hasRole('auditor') && $this->unit($user, $provider->unit_id);
    }

    public function delete(User $user, InsuranceProvider $provider): bool
    {
        return $user->hasPermission('insurance_providers.delete') && $user->hasRole('billing');
    }

    private function unit(User $user, ?int $unitId): bool
    {
        return $user->isMaster() || ! $unitId || (int) session('current_unit_id') === $unitId;
    }
}
