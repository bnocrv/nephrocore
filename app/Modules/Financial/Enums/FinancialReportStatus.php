<?php

namespace App\Modules\Financial\Enums;

enum FinancialReportStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Generated = 'generated';
    case Failed = 'failed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',self::Processing => 'Processando',self::Generated => 'Gerado',self::Failed => 'Falhou',self::Cancelled => 'Cancelado'
        };
    }
}
