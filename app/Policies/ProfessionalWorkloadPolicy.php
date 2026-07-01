<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;

class ProfessionalWorkloadPolicy
{
    public function view(User $u, HealthcareProfessional $p): bool
    {
        return $u->hasPermission('professional_workload.view') && ($u->isMaster() || $u->healthcareProfessional?->id === $p->id || $u->hasAnyRole('administrator', 'auditor'));
    }
}
