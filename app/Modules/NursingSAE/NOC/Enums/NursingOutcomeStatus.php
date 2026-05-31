<?php

namespace App\Modules\NursingSAE\NOC\Enums;

enum NursingOutcomeStatus: string
{
    case Active = 'active';
    case Achieved = 'achieved';
    case PartiallyAchieved = 'partially_achieved';
    case NotAchieved = 'not_achieved';
    case Suspended = 'suspended';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Ativo',
            self::Achieved => 'Atingido',
            self::PartiallyAchieved => 'Parcialmente atingido',
            self::NotAchieved => 'Não atingido',
            self::Suspended => 'Suspenso',
            self::Cancelled => 'Cancelado',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
