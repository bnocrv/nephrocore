<?php

namespace App\Modules\NursingSAE\NIC\Enums;

enum NicPrescriptionFrequency: string
{
    case Once = 'once';
    case EverySession = 'every_session';
    case Hourly = 'hourly';
    case Every30Minutes = 'every_30_minutes';
    case EveryShift = 'every_shift';
    case Daily = 'daily';
    case Weekly = 'weekly';
    case AsNeeded = 'as_needed';

    public function label(): string
    {
        return match ($this) {
            self::Once => 'Uma vez',self::EverySession => 'Toda sessão',self::Hourly => 'A cada hora',self::Every30Minutes => 'A cada 30 minutos',self::EveryShift => 'Todo turno',self::Daily => 'Diário',self::Weekly => 'Semanal',self::AsNeeded => 'Se necessário'
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
