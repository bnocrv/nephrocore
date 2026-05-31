<?php

namespace App\Modules\Scheduling\Enums;

enum SchedulingRuleExecutionStatus: string
{
    case Passed = 'passed';
    case Warning = 'warning';
    case Blocked = 'blocked';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Passed => 'Aprovado',
            self::Warning => 'Com alertas',
            self::Blocked => 'Bloqueado',
            self::Failed => 'Falhou',
        };
    }
}
