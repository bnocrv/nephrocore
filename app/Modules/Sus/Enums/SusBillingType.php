<?php

namespace App\Modules\Sus\Enums;

enum SusBillingType: string
{
    case Apac = 'apac';
    case Bpa = 'bpa';
    case Sia = 'sia';
    case Aih = 'aih';

    public function label(): string
    {
        return match ($this) {
            self::Apac => 'APAC',self::Bpa => 'BPA',self::Sia => 'SIA/SUS',self::Aih => 'AIH (preparado)'
        };
    }
}
