<?php

namespace App\Modules\Billing\Enums;

enum InsurancePlanCategory: string
{
    case Individual = 'individual';
    case Family = 'family';
    case Corporate = 'corporate';
    case Public = 'public';
    case SelfPay = 'self_pay';

    public function label(): string
    {
        return match ($this) {
            self::Individual => 'Individual',
            self::Family => 'Familiar',
            self::Corporate => 'Empresarial',
            self::Public => 'Público',
            self::SelfPay => 'Particular',
        };
    }
}
