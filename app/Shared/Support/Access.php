<?php

namespace App\Shared\Support;

use App\Models\User;

class Access
{
    public static function hasRole(?User $user, string $role): bool
    {
        return $user?->hasRole($role) ?? false;
    }

    public static function hasPermission(?User $user, string $permission): bool
    {
        return $user?->hasPermission($permission) ?? false;
    }

    public static function canAccessModule(?User $user, string $module): bool
    {
        return $user?->canAccessModule($module) ?? false;
    }

    public static function canManage(?User $user, string $module): bool
    {
        return self::hasPermission($user, "{$module}.manage");
    }

    public static function canView(?User $user, string $module): bool
    {
        return self::hasPermission($user, "{$module}.view");
    }
}
