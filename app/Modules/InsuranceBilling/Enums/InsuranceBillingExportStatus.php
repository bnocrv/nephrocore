<?php

namespace App\Modules\InsuranceBilling\Enums;

enum InsuranceBillingExportStatus: string
{
    case Generated = 'generated';
    case Submitted = 'submitted';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Generated => 'Gerado', self::Submitted => 'Enviado', self::Accepted => 'Aceito', self::Rejected => 'Rejeitado', self::Failed => 'Falhou', self::Cancelled => 'Cancelado',
        };
    }
}
