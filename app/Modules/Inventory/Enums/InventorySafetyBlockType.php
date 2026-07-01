<?php

namespace App\Modules\Inventory\Enums;

enum InventorySafetyBlockType: string
{
    case Expired = 'expired';
    case Recall = 'recall';
    case Quarantine = 'quarantine';
    case QualityDeviation = 'quality_deviation';
    case ContaminationRisk = 'contamination_risk';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Expired => 'Vencimento', self::Recall => 'Recall', self::Quarantine => 'Quarentena', self::QualityDeviation => 'Desvio de qualidade', self::ContaminationRisk => 'Risco de contaminação', self::Manual => 'Manual'
        };
    }
}
