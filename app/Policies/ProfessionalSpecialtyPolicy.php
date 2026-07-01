<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalSpecialty;

class ProfessionalSpecialtyPolicy
{
    public function create(User $u): bool
    {
        return $u->hasPermission('healthcare_professionals.manage_specialties') && ! $u->hasRole('auditor');
    }

    public function update(User $u, ProfessionalSpecialty $s): bool
    {
        return $this->create($u);
    }
}
