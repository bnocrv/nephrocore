<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisSector;

class DialysisSectorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('dialysis_sectors.view');
    }

    public function view(User $user, DialysisSector $sector): bool
    {
        return $user->hasPermission('dialysis_sectors.view') && $this->sameUnit($sector->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('dialysis_sectors.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, DialysisSector $sector): bool
    {
        return $user->hasPermission('dialysis_sectors.update') && ! $user->hasRole('auditor') && $this->sameUnit($sector->unit_id);
    }

    public function delete(User $user, DialysisSector $sector): bool
    {
        return $user->hasPermission('dialysis_sectors.delete') && ! $user->hasRole('auditor') && $this->sameUnit($sector->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
