<?php

namespace App\Modules\ClinicalProtocols\Enums;

enum ClinicalProtocolStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Draft = 'draft';
    case Archived = 'archived';
}
