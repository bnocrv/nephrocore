<?php

namespace App\Modules\Inventory\Enums;

enum InventoryBatchRecallType: string
{
    case SupplierRecall = 'supplier_recall';
    case AnvisaAlert = 'anvisa_alert';
    case InternalBlock = 'internal_block';
    case QualityDeviation = 'quality_deviation';
    case ExpirationRisk = 'expiration_risk';
    case ContaminationRisk = 'contamination_risk';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::SupplierRecall => 'Recall do fornecedor', self::AnvisaAlert => 'Alerta ANVISA', self::InternalBlock => 'Bloqueio interno', self::QualityDeviation => 'Desvio de qualidade', self::ExpirationRisk => 'Risco de validade', self::ContaminationRisk => 'Risco de contaminação', self::Other => 'Outro'
        };
    }
}
