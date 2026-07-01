<?php

namespace App\Modules\Inventory\Enums;

enum InventoryTraceReportType: string
{
    case BatchFullTrace = 'batch_full_trace';
    case PatientExposure = 'patient_exposure';
    case RecallReport = 'recall_report';
    case LocationTrace = 'location_trace';
    case ConsumptionTrace = 'consumption_trace';

    public function label(): string
    {
        return match ($this) {
            self::BatchFullTrace => 'Rastreabilidade completa do lote', self::PatientExposure => 'Exposição de pacientes', self::RecallReport => 'Relatório de recall', self::LocationTrace => 'Rastreio por local', self::ConsumptionTrace => 'Rastreio de consumo'
        };
    }
}
