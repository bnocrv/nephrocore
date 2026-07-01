<?php

namespace App\Modules\Financial\Enums;

enum FinancialIndicatorCalculationType: string
{
    case Sum = 'sum';
    case Average = 'average';
    case Percentage = 'percentage';
    case Ratio = 'ratio';
    case Variation = 'variation';
    case CustomService = 'custom_service';

    public function label(): string
    {
        return match ($this) {
            self::Sum => 'Soma',self::Average => 'Média',self::Percentage => 'Percentual',self::Ratio => 'Razão',self::Variation => 'Variação',self::CustomService => 'Serviço customizado'
        };
    }
}
