<?php

namespace App\Modules\Compliance\Enums;

enum AuditAction: string
{
    case Login = 'login';
    case Logout = 'logout';
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Activate = 'activate';
    case Deactivate = 'deactivate';
    case ForceLogout = 'force_logout';
    case ResetPassword = 'reset_password';
    case PermissionChange = 'permission_change';
    case RoleChange = 'role_change';
    case SensitiveAction = 'sensitive_action';
    case AccessDenied = 'access_denied';
}
