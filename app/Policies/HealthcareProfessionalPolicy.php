<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;

class HealthcareProfessionalPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('healthcare_professionals.view');
    }

    public function view(User $u, HealthcareProfessional $p): bool
    {
        return $u->hasPermission('healthcare_professionals.view') || $p->user_id === $u->id;
    }

    public function viewWorkload(User $u, HealthcareProfessional $p): bool
    {
        return $u->hasPermission('professional_workload.view') && ($u->isMaster() || $u->healthcareProfessional?->id === $p->id || $u->hasAnyRole('administrator', 'auditor'));
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('healthcare_professionals.create') && ! $u->hasRole('auditor');
    }

    public function update(User $u, HealthcareProfessional $p): bool
    {
        return $u->hasPermission('healthcare_professionals.update') && ! $u->hasRole('auditor');
    }
}
