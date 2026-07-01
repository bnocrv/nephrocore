<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalRosterShift;

class ProfessionalShiftAttendancePolicy
{
    public function manage(User $u, ProfessionalRosterShift $m): bool
    {
        return $u->hasPermission('professional_shift_attendance.manage') && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }
}
