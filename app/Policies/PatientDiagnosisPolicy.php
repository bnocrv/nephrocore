<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientDiagnosis;
use Illuminate\Support\Facades\Schema;

class PatientDiagnosisPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('diagnoses.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, PatientDiagnosis $diagnosis): bool
    {
        return $user->hasPermission('diagnoses.view') && $this->sameUnit($user, $diagnosis->unit_id);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('diagnoses.create') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, PatientDiagnosis $diagnosis): bool
    {
        return $user->hasPermission('diagnoses.update') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $diagnosis->unit_id);
    }

    public function confirm(User $user, PatientDiagnosis $diagnosis): bool
    {
        return $user->hasPermission('diagnoses.confirm') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $diagnosis->unit_id);
    }

    public function ruleOut(User $user, PatientDiagnosis $diagnosis): bool
    {
        return $user->hasPermission('diagnoses.rule_out') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $diagnosis->unit_id);
    }

    public function resolve(User $user, PatientDiagnosis $diagnosis): bool
    {
        return $user->hasPermission('diagnoses.resolve') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $diagnosis->unit_id);
    }

    public function setPrimary(User $user, PatientDiagnosis $diagnosis): bool
    {
        return $user->hasPermission('diagnoses.set_primary') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $diagnosis->unit_id);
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
