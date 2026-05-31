<?php

namespace App\Modules\Clinical\Enums;

enum AllergyType: string
{
    case Medication = 'medication';
    case Food = 'food';
    case Latex = 'latex';
    case Contrast = 'contrast';
    case Environmental = 'environmental';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Medication => 'Medicamento',
            self::Food => 'Alimento',
            self::Latex => 'Látex',
            self::Contrast => 'Contraste',
            self::Environmental => 'Ambiental',
            self::Other => 'Outra',
        };
    }
}
