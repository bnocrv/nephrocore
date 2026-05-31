<?php

namespace App\Modules\Core\Enums;

enum NotificationCategory: string
{
    case System = 'system';
    case Security = 'security';
    case Administration = 'administration';
    case Compliance = 'compliance';
    case Clinical = 'clinical';
    case Dialysis = 'dialysis';
    case Billing = 'billing';
    case Inventory = 'inventory';
    case Financial = 'financial';

    public function label(): string
    {
        return match ($this) {
            self::System => 'Sistema',
            self::Security => 'Segurança',
            self::Administration => 'Administração',
            self::Compliance => 'Compliance',
            self::Clinical => 'Clínico',
            self::Dialysis => 'Hemodiálise',
            self::Billing => 'Faturamento',
            self::Inventory => 'Estoque',
            self::Financial => 'Financeiro',
        };
    }
}
