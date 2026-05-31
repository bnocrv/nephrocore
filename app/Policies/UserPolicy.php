<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermission('users.update') && ! ($target->isMaster() && ! $user->isMaster());
    }

    public function view(User $user, User $target): bool
    {
        return $user->hasPermission('users.view') && ! ($target->isMaster() && ! $user->isMaster());
    }

    public function toggle(User $user, User $target): bool
    {
        return $this->update($user, $target) && $user->id !== $target->id;
    }

    public function activate(User $user, User $target): bool
    {
        return $user->hasPermission('users.activate') && ! ($target->isMaster() && ! $user->isMaster());
    }

    public function deactivate(User $user, User $target): bool
    {
        return $user->hasPermission('users.deactivate') && $user->id !== $target->id && ! ($target->isMaster() && ! $user->isMaster());
    }

    public function resetPassword(User $user, User $target): bool
    {
        return $user->hasPermission('users.reset_password') && $user->id !== $target->id && ! ($target->isMaster() && ! $user->isMaster());
    }

    public function forceLogout(User $user, User $target): bool
    {
        return $user->hasPermission('users.force_logout') && ! ($target->isMaster() && ! $user->isMaster());
    }

    public function delete(User $user, User $target): bool
    {
        return $user->hasPermission('users.delete') && ! $target->isMaster() && $user->id !== $target->id;
    }
}
