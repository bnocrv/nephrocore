<?php

namespace App\Enums;

enum PatientTreatmentPhase: string
{
    case Conservative = 'conservative';
    case Ambulatory = 'ambulatory';
    case Dialysis = 'dialysis';
    case Transplanted = 'transplanted';

    public function label(): string
    {
        return match ($this) {
            self::Conservative => 'Conservador',
            self::Ambulatory => 'Ambulatorial',
            self::Dialysis => 'Dialise',
            self::Transplanted => 'Transplantado',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Conservative => 'info',
            self::Ambulatory => 'neutral',
            self::Dialysis => 'warning',
            self::Transplanted => 'active',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $phase): array => [$phase->value => $phase->label()])->all();
    }
}
