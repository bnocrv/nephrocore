<?php

namespace App\Policies;

use App\Models\User;

class PermissionPolicy
{
    public function viewMatrix(User $user): bool
    {
        return $user->hasPermission('permissions.manage');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('permissions.manage');
    }
}
