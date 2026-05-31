<?php

namespace App\Enums;

enum ClinicalEvolutionType: string
{
    case Medical = 'medical';
    case Nursing = 'nursing';
    case Nutrition = 'nutrition';
    case Psychology = 'psychology';
    case SocialService = 'social_service';

    public function label(): string
    {
        return match ($this) {
            self::Medical => 'Medica',
            self::Nursing => 'Enfermagem',
            self::Nutrition => 'Nutricao',
            self::Psychology => 'Psicologia',
            self::SocialService => 'Servico social',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $type): array => [$type->value => $type->label()])->all();
    }
}
