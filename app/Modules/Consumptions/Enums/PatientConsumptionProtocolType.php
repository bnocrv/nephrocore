<?php

namespace App\Modules\Consumptions\Enums;

enum PatientConsumptionProtocolType: string
{
    case HemodialysisStandard = 'hemodialysis_standard';
    case CatheterDressing = 'catheter_dressing';
    case AvfPuncture = 'avf_puncture';
    case EmergencyKit = 'emergency_kit';
    case MedicationProtocol = 'medication_protocol';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::HemodialysisStandard => 'Hemodiálise padrão',
            self::CatheterDressing => 'Curativo de cateter',
            self::AvfPuncture => 'Punção de FAV',
            self::EmergencyKit => 'Kit de emergência',
            self::MedicationProtocol => 'Protocolo medicamentoso',
            self::Custom => 'Personalizado',
        };
    }
}
