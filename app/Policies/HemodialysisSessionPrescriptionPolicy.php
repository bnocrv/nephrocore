<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\HemodialysisSessionPrescription;

class HemodialysisSessionPrescriptionPolicy
{
    public function view(User $user, HemodialysisSessionPrescription $application): bool
    {
        return $user->hasPermission('dialysis_prescriptions.view') && $this->sameUnit($application->unit_id);
    }

    public function apply(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('session_prescriptions.apply') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    public function override(User $user, HemodialysisSession $session): bool
    {
        return $user->hasPermission('session_prescriptions.override') && ! $user->hasRole('auditor') && $this->sameUnit($session->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
