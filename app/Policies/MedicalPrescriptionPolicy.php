<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Enums\MedicalPrescriptionStatus;
use App\Modules\Clinical\Models\MedicalPrescription;
use App\Modules\Clinical\Models\Patient;
use Illuminate\Support\Facades\Schema;

class MedicalPrescriptionPolicy
{
    public function viewAny(User $user, Patient $patient): bool
    {
        return $user->hasPermission('medical_prescriptions.view') && $this->sameUnit($user, $patient->unit_id);
    }

    public function view(User $user, MedicalPrescription $p): bool
    {
        return $user->hasPermission('medical_prescriptions.view') && $this->sameUnit($user, $p->unit_id);
    }

    public function create(User $user, Patient $patient): bool
    {
        return $user->hasPermission('medical_prescriptions.create') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $patient->unit_id);
    }

    public function update(User $user, MedicalPrescription $p): bool
    {
        return $user->hasPermission('medical_prescriptions.update') && ($user->hasRole('doctor') || $user->isMaster()) && $p->status === MedicalPrescriptionStatus::Draft->value && $this->sameUnit($user, $p->unit_id);
    }

    public function finalize(User $user, MedicalPrescription $p): bool
    {
        return $user->hasPermission('medical_prescriptions.finalize') && ($user->hasRole('doctor') || $user->isMaster()) && $p->status === MedicalPrescriptionStatus::Draft->value && $this->sameUnit($user, $p->unit_id);
    }

    public function cancel(User $user, MedicalPrescription $p): bool
    {
        return $user->hasPermission('medical_prescriptions.cancel') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $p->unit_id);
    }

    public function suspend(User $user, MedicalPrescription $p): bool
    {
        return $user->hasPermission('medical_prescriptions.suspend') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $p->unit_id);
    }

    private function sameUnit(User $user, mixed $unitId): bool
    {
        if ($user->isMaster() || ! $unitId) {
            return true;
        } if (! session('current_unit_id')) {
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
