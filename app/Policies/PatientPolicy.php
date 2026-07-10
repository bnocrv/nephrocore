<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('patients.view');
    }

    public function view(User $user, mixed $patient): bool
    {
        return $user->hasPermission('patients.view') && $this->sameUnit($user, $patient);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('patients.create');
    }

    public function update(User $user, mixed $patient): bool
    {
        return $user->hasPermission('patients.update') && ! $user->hasRole('auditor') && $this->sameUnit($user, $patient);
    }

    public function activate(User $user, mixed $patient): bool
    {
        return $user->hasPermission('patients.activate') && $this->sameUnit($user, $patient);
    }

    public function deactivate(User $user, mixed $patient): bool
    {
        return $user->hasPermission('patients.deactivate') && $this->sameUnit($user, $patient);
    }

    public function transfer(User $user, mixed $patient): bool
    {
        return $user->hasPermission('patients.transfer') && ! $user->hasRole('nurse') && $this->sameUnit($user, $patient);
    }

    public function markDeceased(User $user, mixed $patient): bool
    {
        return $user->hasPermission('patients.mark_deceased') && ! $user->hasRole('operator') && $this->sameUnit($user, $patient);
    }

    public function delete(User $user, mixed $patient): bool
    {
        return false;
    }

    private function sameUnit(User $user, mixed $patient): bool
    {
        if ($user->isMaster() || ! $patient->unit_id) {
            return true;
        }

        try {
            return session('current_unit_id') && (int) session('current_unit_id') === (int) $patient->unit_id;
        } catch (\Throwable) {
            app(AuditLogger::class)->blocked('patients.access_blocked', $patient, [
                'patient_id' => $patient->id,
                'unit_id' => $patient->unit_id,
            ], request());

            return false;
        }
    }
}
