<?php

namespace App\Modules\NursingSAE\NOC\Enums;

enum NursingOutcomeProgressStatus: string
{
    case Improved = 'improved';
    case Stable = 'stable';
    case Worsened = 'worsened';
    case Achieved = 'achieved';
    case NotEvaluable = 'not_evaluable';

    public function label(): string
    {
        return match ($this) {
            self::Improved => 'Melhorou',
            self::Stable => 'Estável',
            self::Worsened => 'Piorou',
            self::Achieved => 'Atingido',
            self::NotEvaluable => 'Não avaliável',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $status): array => [$status->value => $status->label()])->all();
    }
}
