<?php

namespace App\Modules\Inventory\Enums;

enum InventoryDisposalReason: string
{
    case Expired = 'expired';
    case Recall = 'recall';
    case Damaged = 'damaged';
    case QualityDeviation = 'quality_deviation';
    case ContaminationRisk = 'contamination_risk';
    case Loss = 'loss';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Expired => 'Vencido', self::Recall => 'Recall', self::Damaged => 'Danificado', self::QualityDeviation => 'Desvio de qualidade', self::ContaminationRisk => 'Risco de contaminação', self::Loss => 'Perda', self::Other => 'Outro'
        };
    }
}
