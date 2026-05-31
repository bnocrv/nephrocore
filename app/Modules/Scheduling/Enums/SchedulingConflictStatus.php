<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingConflictStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Ignored = 'ignored';
    case Overridden = 'overridden';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Aberto',
            self::Resolved => 'Resolvido',
            self::Ignored => 'Ignorado',
            self::Overridden => 'Sobrescrito',
        };
    }
}
