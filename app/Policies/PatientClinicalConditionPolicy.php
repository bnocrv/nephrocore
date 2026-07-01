<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientClinicalCondition;
use Illuminate\Support\Facades\Schema;

class PatientClinicalConditionPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('clinical_conditions.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, PatientClinicalCondition $condition): bool
    {
        return $user->hasPermission('clinical_conditions.view') && $this->sameUnit($user, $condition->unit_id);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('clinical_conditions.create') && ! $user->hasRole('auditor') && ! $user->hasRole('operator') && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, PatientClinicalCondition $condition): bool
    {
        return $user->hasPermission('clinical_conditions.update') && ! $user->hasRole('auditor') && ! $user->hasRole('operator') && $this->sameUnit($user, $condition->unit_id);
    }

    public function resolve(User $user, PatientClinicalCondition $condition): bool
    {
        return $user->hasPermission('clinical_conditions.resolve') && ! $user->hasRole('auditor') && ! $user->hasRole('operator') && $this->sameUnit($user, $condition->unit_id);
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
