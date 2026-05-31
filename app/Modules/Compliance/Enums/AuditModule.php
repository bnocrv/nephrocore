<?php

namespace App\Modules\Compliance\Enums;

enum AuditModule: string
{
    case Auth = 'auth';
    case Users = 'users';
    case Security = 'security';
    case Rbac = 'rbac';
    case Dashboard = 'dashboard';
    case System = 'system';
    case Compliance = 'compliance';
}
