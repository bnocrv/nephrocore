<?php

namespace App\Modules\Clinical\Enums;

enum MedicationFrequency: string
{
    case OnceDaily = 'once_daily';
    case TwiceDaily = 'twice_daily';
    case ThreeTimesDaily = 'three_times_daily';
    case FourTimesDaily = 'four_times_daily';
    case Every6Hours = 'every_6_hours';
    case Every8Hours = 'every_8_hours';
    case Every12Hours = 'every_12_hours';
    case Weekly = 'weekly';
    case AsNeeded = 'as_needed';
    case Continuous = 'continuous';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::OnceDaily => '1x ao dia', self::TwiceDaily => '2x ao dia', self::ThreeTimesDaily => '3x ao dia', self::FourTimesDaily => '4x ao dia', self::Every6Hours => 'A cada 6 horas', self::Every8Hours => 'A cada 8 horas', self::Every12Hours => 'A cada 12 horas', self::Weekly => 'Semanal', self::AsNeeded => 'Se necessário', self::Continuous => 'Contínuo', self::Custom => 'Personalizada'
        };
    }
}
