<?php

namespace App\Modules\Billing\Enums;

enum AccommodationType: string
{
    case Ward = 'ward';
    case Apartment = 'apartment';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Ward => 'Enfermaria',
            self::Apartment => 'Apartamento',
            self::NotApplicable => 'Não aplicável',
        };
    }
}
