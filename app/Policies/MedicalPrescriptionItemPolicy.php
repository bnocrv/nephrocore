<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Clinical\Models\MedicalPrescriptionItem;
use Illuminate\Support\Facades\Schema;

class MedicalPrescriptionItemPolicy
{
    public function manage(User $user, MedicalPrescriptionItem $item): bool
    {
        return $user->hasPermission('medical_prescription_items.manage') && ($user->hasRole('doctor') || $user->isMaster()) && $this->sameUnit($user, $item->unit_id);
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
