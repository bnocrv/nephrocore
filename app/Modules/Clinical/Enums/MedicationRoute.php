<?php

namespace App\Modules\Clinical\Enums;

enum MedicationRoute: string
{
    case Oral = 'oral';
    case Intravenous = 'intravenous';
    case Intramuscular = 'intramuscular';
    case Subcutaneous = 'subcutaneous';
    case Topical = 'topical';
    case Inhaled = 'inhaled';
    case Enteral = 'enteral';
    case Dialysis = 'dialysis';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Oral => 'Oral', self::Intravenous => 'Intravenosa', self::Intramuscular => 'Intramuscular', self::Subcutaneous => 'Subcutânea', self::Topical => 'Tópica', self::Inhaled => 'Inalatória', self::Enteral => 'Enteral', self::Dialysis => 'Dialítica', self::Other => 'Outra'
        };
    }
}
