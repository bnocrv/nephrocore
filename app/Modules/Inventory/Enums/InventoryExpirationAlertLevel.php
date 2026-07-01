<?php

namespace App\Modules\Inventory\Enums;

enum InventoryExpirationAlertLevel: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Critical = 'critical';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Informativo', self::Warning => 'Atenção', self::Critical => 'Crítico', self::Expired => 'Vencido'
        };
    }
}
