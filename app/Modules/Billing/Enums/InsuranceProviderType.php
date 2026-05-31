<?php

namespace App\Modules\Billing\Enums;

enum InsuranceProviderType: string
{
    case Private = 'private';
    case Public = 'public';
    case Insurance = 'insurance';
    case SelfPay = 'self_pay';

    public function label(): string
    {
        return match ($this) {
            self::Private => 'Privado',
            self::Public => 'Público',
            self::Insurance => 'Convênio',
            self::SelfPay => 'Particular',
        };
    }
}
