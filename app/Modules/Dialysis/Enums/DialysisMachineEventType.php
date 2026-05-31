<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisMachineEventType: string
{
    case PreventiveMaintenance = 'preventive_maintenance';
    case CorrectiveMaintenance = 'corrective_maintenance';
    case Calibration = 'calibration';
    case Disinfection = 'disinfection';
    case Installation = 'installation';
    case Inspection = 'inspection';
    case Failure = 'failure';
    case Block = 'block';
    case Unblock = 'unblock';
    case Relocation = 'relocation';
    case SoftwareUpdate = 'software_update';
    case Observation = 'observation';

    public function label(): string
    {
        return match ($this) {
            self::PreventiveMaintenance => 'Manutenção preventiva',
            self::CorrectiveMaintenance => 'Manutenção corretiva',
            self::Calibration => 'Calibração',
            self::Disinfection => 'Desinfecção',
            self::Installation => 'Instalação',
            self::Inspection => 'Inspeção',
            self::Failure => 'Falha',
            self::Block => 'Bloqueio',
            self::Unblock => 'Desbloqueio',
            self::Relocation => 'Movimentação',
            self::SoftwareUpdate => 'Atualização de software',
            self::Observation => 'Observação',
        };
    }
}
