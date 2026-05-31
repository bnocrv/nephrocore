<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Compliance\Models\AuditLog;

class AuditLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('audit.view');
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        return $user->hasPermission('audit.view');
    }

    public function export(User $user): bool
    {
        return $user->hasPermission('audit.export');
    }

    public function manage(User $user): bool
    {
        return $user->hasPermission('audit.manage');
    }
}
