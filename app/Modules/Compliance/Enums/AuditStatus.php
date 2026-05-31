<?php

namespace App\Modules\Compliance\Enums;

enum AuditStatus: string
{
    case Success = 'success';
    case Failed = 'failed';
    case Blocked = 'blocked';
}
