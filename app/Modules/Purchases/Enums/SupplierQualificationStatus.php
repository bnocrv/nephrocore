<?php

namespace App\Modules\Purchases\Enums;

enum SupplierQualificationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Approved => 'Aprovado',
            self::Rejected => 'Rejeitado',
            self::Expired => 'Expirado',
            self::Suspended => 'Suspenso',
        };
    }
}
