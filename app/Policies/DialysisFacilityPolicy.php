<?php

namespace App\Policies;

use App\Models\User;

class DialysisFacilityPolicy
{
    public function view(User $user): bool
    {
        return $user->hasPermission('dialysis_facility.view') || $user->hasPermission('dialysis.view');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('dialysis_facility.manage') && ! $user->hasRole('auditor');
    }
}
