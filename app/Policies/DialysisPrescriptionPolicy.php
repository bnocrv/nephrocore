<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Enums\DialysisPrescriptionStatus;
use App\Modules\Dialysis\Models\DialysisPrescription;

class DialysisPrescriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('dialysis_prescriptions.view');
    }

    public function view(User $user, DialysisPrescription $prescription): bool
    {
        return $user->hasPermission('dialysis_prescriptions.view') && $this->sameUnit($prescription->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('dialysis_prescriptions.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, DialysisPrescription $prescription): bool
    {
        return $user->hasPermission('dialysis_prescriptions.update') && ! $user->hasRole('auditor') && $this->sameUnit($prescription->unit_id) && $prescription->status === DialysisPrescriptionStatus::Draft->value;
    }

    public function finalize(User $user, DialysisPrescription $prescription): bool
    {
        return $user->hasPermission('dialysis_prescriptions.finalize') && ! $user->hasRole('auditor') && $this->sameUnit($prescription->unit_id);
    }

    public function cancel(User $user, DialysisPrescription $prescription): bool
    {
        return $user->hasPermission('dialysis_prescriptions.cancel') && ! $user->hasRole('auditor') && $this->sameUnit($prescription->unit_id);
    }

    public function version(User $user, DialysisPrescription $prescription): bool
    {
        return $user->hasPermission('dialysis_prescriptions.version') && ! $user->hasRole('auditor') && $this->sameUnit($prescription->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
