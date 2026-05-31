<?php

namespace App\Modules\Dialysis\Enums;

enum LiveSessionStatus: string
{
    case Waiting = 'waiting';
    case Stable = 'stable';
    case Attention = 'attention';
    case Critical = 'critical';
    case Completed = 'completed';
    case Unavailable = 'unavailable';

    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Aguardando',
            self::Stable => 'Estável',
            self::Attention => 'Atenção',
            self::Critical => 'Crítico',
            self::Completed => 'Concluída',
            self::Unavailable => 'Indisponível',
        };
    }
}
