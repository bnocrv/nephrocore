<?php

namespace App\Modules\NursingSAE\NIC\Enums;

enum NicMappingStrength: string
{
    case Weak = 'weak';
    case Moderate = 'moderate';
    case Strong = 'strong';
    case Primary = 'primary';

    public function label(): string
    {
        return match ($this) {
            self::Weak => 'Fraco',self::Moderate => 'Moderado',self::Strong => 'Forte',self::Primary => 'Primário'
        };
    }

    public function score(): int
    {
        return match ($this) {
            self::Primary,self::Strong => 40,self::Moderate => 25,self::Weak => 10
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
