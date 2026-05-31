<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Administration\Models\Clinic;

class ClinicPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('clinics.view');
    }

    public function view(User $user, Clinic $clinic): bool
    {
        return $user->hasPermission('clinics.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('clinics.create');
    }

    public function update(User $user, Clinic $clinic): bool
    {
        return $user->hasPermission('clinics.update');
    }

    public function delete(User $user, Clinic $clinic): bool
    {
        return $user->hasPermission('clinics.delete');
    }
}
