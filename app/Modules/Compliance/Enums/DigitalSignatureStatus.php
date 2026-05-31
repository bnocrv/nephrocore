<?php

namespace App\Modules\Compliance\Enums;

enum DigitalSignatureStatus: string
{
    case Pending = 'pending';
    case Signed = 'signed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Signed => 'Assinado',
            self::Rejected => 'Rejeitado',
            self::Cancelled => 'Cancelado',
            self::Expired => 'Expirado',
            self::Failed => 'Falhou',
        };
    }
}
