<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalRoster;

class ProfessionalRosterPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('professional_rosters.view');
    }

    public function view(User $u, ProfessionalRoster $m): bool
    {
        return $u->hasPermission('professional_rosters.view') && $this->unit($u, $m->unit_id);
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('professional_rosters.create') && ! $u->hasRole('auditor');
    }

    public function update(User $u, ProfessionalRoster $m): bool
    {
        return $u->hasPermission('professional_rosters.update') && ! $u->hasRole('auditor') && $this->unit($u, $m->unit_id);
    }

    public function approve(User $u, ProfessionalRoster $m): bool
    {
        return $u->hasPermission('professional_rosters.approve') && $this->unit($u, $m->unit_id);
    }

    public function publish(User $u, ProfessionalRoster $m): bool
    {
        return $u->hasPermission('professional_rosters.publish') && $this->unit($u, $m->unit_id);
    }

    private function unit(User $u, int $id): bool
    {
        return $u->isMaster() || (int) session('current_unit_id') === $id;
    }
}
