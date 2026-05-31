<?php

namespace App\Modules\Billing\Enums;

enum RelationshipType: string
{
    case Holder = 'holder';
    case Spouse = 'spouse';
    case Child = 'child';
    case Dependent = 'dependent';
    case Guardian = 'guardian';

    public function label(): string
    {
        return match ($this) {
            self::Holder => 'Titular',
            self::Spouse => 'Cônjuge',
            self::Child => 'Filho(a)',
            self::Dependent => 'Dependente',
            self::Guardian => 'Responsável',
        };
    }
}
