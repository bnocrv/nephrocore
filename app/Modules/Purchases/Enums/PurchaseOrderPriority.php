<?php

namespace App\Modules\Purchases\Enums;

enum PurchaseOrderPriority: string
{
    case Routine = 'routine';
    case Priority = 'priority';
    case Urgent = 'urgent';
    case Emergency = 'emergency';

    public function label(): string
    {
        return match ($this) {
            self::Routine => 'Rotina',
            self::Priority => 'Prioritário',
            self::Urgent => 'Urgente',
            self::Emergency => 'Emergencial',
        };
    }
}
