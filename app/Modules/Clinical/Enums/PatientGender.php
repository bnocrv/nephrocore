<?php

namespace App\Modules\Clinical\Enums;

enum PatientGender: string
{
    case Male = 'male';
    case Female = 'female';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Male => 'Masculino',
            self::Female => 'Feminino',
            self::Other => 'Outro',
        };
    }
}
