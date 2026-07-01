<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientRiskFactor;
use Illuminate\Support\Facades\Schema;

class PatientRiskFactorPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_risk_factors.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, PatientRiskFactor $riskFactor): bool
    {
        return $user->hasPermission('patient_risk_factors.view') && $this->sameUnit($user, $riskFactor->unit_id);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('patient_risk_factors.create') && ! $user->hasRole('auditor') && ! $user->hasRole('operator') && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, PatientRiskFactor $riskFactor): bool
    {
        return $user->hasPermission('patient_risk_factors.update') && ! $user->hasRole('auditor') && ! $user->hasRole('operator') && $this->sameUnit($user, $riskFactor->unit_id);
    }

    private function sameUnit(User $user, mixed $unitId): bool
    {
        if ($user->isMaster() || ! $unitId) {
            return true;
        }
        if (! session('current_unit_id')) {
            return $this->belongsToUnit($user, $unitId);
        }

        return (int) session('current_unit_id') === (int) $unitId || $this->belongsToUnit($user, $unitId);
    }

    private function belongsToUnit(User $user, mixed $unitId): bool
    {
        try {
            return Schema::hasTable('unit_user') && $user->activeUnits()->where('units.id', $unitId)->exists();
        } catch (\Throwable) {
            return false;
        }
    }
}
