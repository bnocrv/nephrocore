<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;

class ProfessionalShiftSwapPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('professional_shift_swaps.view');
    }

    public function create(User $u): bool
    {
        return $u->hasPermission('professional_shift_swaps.request');
    }

    public function approve(User $u, ProfessionalShiftSwapRequest $m): bool
    {
        return $u->hasPermission('professional_shift_swaps.approve') && ($u->isMaster() || (int) session('current_unit_id') === (int) $m->unit_id);
    }
}
