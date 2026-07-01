<?php

namespace App\Modules\NursingSAE\NIC\Enums;

enum NicActivityType: string
{
    case Assessment = 'assessment';
    case Monitoring = 'monitoring';
    case Education = 'education';
    case Prevention = 'prevention';
    case Procedure = 'procedure';
    case Documentation = 'documentation';
    case Communication = 'communication';

    public function label(): string
    {
        return match ($this) {
            self::Assessment => 'Avaliação',self::Monitoring => 'Monitorização',self::Education => 'Educação',self::Prevention => 'Prevenção',self::Procedure => 'Procedimento',self::Documentation => 'Documentação',self::Communication => 'Comunicação'
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
