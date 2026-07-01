<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;

class HemodialysisSessionMeasurementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('hemodialysis_measurements.view');
    }

    public function view(User $user, HemodialysisSessionMeasurement $measurement): bool
    {
        return $user->hasPermission('hemodialysis_measurements.view') && $this->sameUnit($measurement->unit_id);
    }

    public function create(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('hemodialysis_measurements.create') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
