<?php

namespace App\Modules\Financial\Enums;

enum FinancialCashFlowType: string
{
    case Inflow = 'inflow';
    case Outflow = 'outflow';

    public function label(): string
    {
        return match ($this) {
            self::Inflow => 'Entrada',self::Outflow => 'Saída'
        };
    }
}
