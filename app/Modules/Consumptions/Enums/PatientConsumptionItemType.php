<?php

namespace App\Modules\Consumptions\Enums;

enum PatientConsumptionItemType: string
{
    case Medication = 'medication';
    case DialysisSupply = 'dialysis_supply';
    case MedicalMaterial = 'medical_material';
    case ProcedureMaterial = 'procedure_material';
    case EmergencyMaterial = 'emergency_material';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Medication => 'Medicamento',
            self::DialysisSupply => 'Insumo de hemodiálise',
            self::MedicalMaterial => 'Material médico',
            self::ProcedureMaterial => 'Material de procedimento',
            self::EmergencyMaterial => 'Material de emergência',
            self::Other => 'Outro',
        };
    }
}
