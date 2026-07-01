<?php

namespace App\Modules\Pharmacy\Enums;

enum PharmacyInterventionStatus: string
{
    case Open = 'open';
    case WaitingResponse = 'waiting_response';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Resolved = 'resolved';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberta',self::WaitingResponse => 'Aguardando resposta',self::Accepted => 'Aceita',self::Rejected => 'Rejeitada',self::Resolved => 'Resolvida',self::Cancelled => 'Cancelada'
        };
    }
}
