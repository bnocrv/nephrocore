<?php

namespace App\Modules\InsuranceBilling\Policies;

use App\Models\User;

class TissVersionPolicy
{
    public function viewAny(User $u): bool
    {
        return $u->hasPermission('tiss_versions.view');
    }
}
