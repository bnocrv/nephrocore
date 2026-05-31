<?php

namespace App\Policies;

use App\Models\User;

class ProfilePolicy
{
    public function update(User $user): bool
    {
        return $user->hasPermission('profile.update');
    }
}
