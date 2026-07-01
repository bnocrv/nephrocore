<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalUnitAssignment;

class ProfessionalUnitAssignmentPolicy
{
    public function create(User $u): bool
    {
        return $u->hasPermission('healthcare_professionals.manage_assignments') && ! $u->hasRole('auditor');
    }

    public function update(User $u, ProfessionalUnitAssignment $a): bool
    {
        return $this->create($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $a->unit_id);
    }
}
