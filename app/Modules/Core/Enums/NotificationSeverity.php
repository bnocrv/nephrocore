<?php

namespace App\Modules\Core\Enums;

enum NotificationSeverity: string
{
    case Info = 'info';
    case Success = 'success';
    case Warning = 'warning';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Informação',
            self::Success => 'Sucesso',
            self::Warning => 'Atenção',
            self::Critical => 'Crítica',
        };
    }
}
