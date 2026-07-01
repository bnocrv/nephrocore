<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalTeamMember;

class ProfessionalTeamMemberPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('healthcare_professionals.view');
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('healthcare_professionals.manage_teams') && ! $u->hasRole('auditor');
    }

    public function update(User $u, ProfessionalTeamMember $m): bool
    {
        return $this->create($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }
}
