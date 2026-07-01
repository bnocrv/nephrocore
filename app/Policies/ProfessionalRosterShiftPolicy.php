<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalRosterShift;

class ProfessionalRosterShiftPolicy
{
    public function create(User $u): bool
    {
        return $u->hasPermission('professional_roster_shifts.manage') && ! $u->hasRole('auditor');
    }

    public function update(User $u, ProfessionalRosterShift $m): bool
    {
        return $this->create($u) && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }

    public function manageAttendance(User $u, ProfessionalRosterShift $m): bool
    {
        return $u->hasPermission('professional_shift_attendance.manage') && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }
}
