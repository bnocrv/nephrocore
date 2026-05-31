<?php

namespace App\Modules\Billing\Enums;

enum PatientInsuranceStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Expired = 'expired';
    case PendingAuthorization = 'pending_authorization';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Inactive => 'Inativo',
            self::Expired => 'Expirado',
            self::PendingAuthorization => 'Autorização pendente',
        };
    }
}
