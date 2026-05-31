<?php

namespace App\Shared\Enums;

enum UserRole: string
{
    case Master = 'master';
    case Administrator = 'administrator';
    case Doctor = 'doctor';
    case Nurse = 'nurse';
    case Operator = 'operator';

    public function label(): string
    {
        return match ($this) {
            self::Master => 'Master',
            self::Administrator => 'Administrador',
            self::Doctor => 'Médico',
            self::Nurse => 'Enfermagem',
            self::Operator => 'Operador',
        };
    }

    public static function values(): array
    {
        return array_map(fn (self $role): string => $role->value, self::cases());
    }
}
