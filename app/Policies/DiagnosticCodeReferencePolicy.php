<?php

namespace App\Policies;

use App\Models\User;

class DiagnosticCodeReferencePolicy
{
    public function search(User $user): bool
    {
        return $user->hasPermission('diagnostic_codes.search');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('diagnostic_codes.manage') && ($user->hasRole('doctor') || $user->isMaster());
    }
}
