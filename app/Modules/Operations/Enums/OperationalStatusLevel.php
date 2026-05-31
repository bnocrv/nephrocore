<?php

namespace App\Modules\Operations\Enums;

enum OperationalStatusLevel: string
{
    case Normal = 'normal';
    case Attention = 'attention';
    case Overloaded = 'overloaded';
    case Critical = 'critical';
    case Offline = 'offline';

    public function label(): string
    {
        return match ($this) {
            self::Normal => 'Normal',
            self::Attention => 'Atenção',
            self::Overloaded => 'Sobrecarregado',
            self::Critical => 'Crítico',
            self::Offline => 'Offline',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Normal => 'emerald',
            self::Attention => 'amber',
            self::Overloaded => 'orange',
            self::Critical => 'red',
            self::Offline => 'slate',
        };
    }
}
