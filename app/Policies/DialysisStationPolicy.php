<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisStation;

class DialysisStationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('dialysis_stations.view');
    }

    public function view(User $user, DialysisStation $station): bool
    {
        return $user->hasPermission('dialysis_stations.view') && $this->sameUnit($station->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('dialysis_stations.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, DialysisStation $station): bool
    {
        return $user->hasPermission('dialysis_stations.update') && ! $user->hasRole('auditor') && $this->sameUnit($station->unit_id);
    }

    public function changeStatus(User $user, DialysisStation $station): bool
    {
        return $user->hasPermission('dialysis_stations.change_status') && ! $user->hasRole('auditor') && $this->sameUnit($station->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
