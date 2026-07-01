<?php

namespace App\Modules\NursingSAE\NIC\Enums;

enum NicInterventionCategory: string
{
    case Safety = 'safety';
    case Hemodialysis = 'hemodialysis';
    case Education = 'education';
    case Comfort = 'comfort';
    case Nutrition = 'nutrition';
    case Documentation = 'documentation';

    public function label(): string
    {
        return match ($this) {
            self::Safety => 'Segurança',self::Hemodialysis => 'Hemodiálise',self::Education => 'Educação',self::Comfort => 'Conforto',self::Nutrition => 'Nutrição',self::Documentation => 'Documentação'
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
