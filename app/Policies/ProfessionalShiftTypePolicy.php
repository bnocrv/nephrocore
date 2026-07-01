<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalShiftType;

class ProfessionalShiftTypePolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('professional_shift_types.view');
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('professional_shift_types.manage') && ! $u->hasRole('auditor');
    }

    public function update(User $u, ProfessionalShiftType $m): bool
    {
        return $this->create($u);
    }
}
