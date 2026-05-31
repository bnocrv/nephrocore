<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisSectorType: string
{
    case Treatment = 'treatment';
    case Isolation = 'isolation';
    case Preparation = 'preparation';
    case Recovery = 'recovery';
    case Nursing = 'nursing';
    case Storage = 'storage';
    case Administrative = 'administrative';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Treatment => 'Tratamento',
            self::Isolation => 'Isolamento',
            self::Preparation => 'Preparo',
            self::Recovery => 'Recuperação',
            self::Nursing => 'Enfermagem',
            self::Storage => 'Armazenamento',
            self::Administrative => 'Administrativo',
            self::Other => 'Outro',
        };
    }
}
