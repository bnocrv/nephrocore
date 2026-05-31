<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisAdequacyStatus: string
{
    case NotCalculated = 'not_calculated';
    case Adequate = 'adequate';
    case Inadequate = 'inadequate';
    case Borderline = 'borderline';
    case Partial = 'partial';

    public function label(): string
    {
        return match ($this) {
            self::NotCalculated => 'Não calculado',
            self::Adequate => 'Adequado',
            self::Inadequate => 'Inadequado',
            self::Borderline => 'Limítrofe',
            self::Partial => 'Parcial',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Adequate => 'emerald',
            self::Borderline, self::Partial => 'amber',
            self::Inadequate => 'red',
            self::NotCalculated => 'slate',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Adequate => 'check-circle',
            self::Borderline => 'alert-circle',
            self::Partial => 'circle-dot',
            self::Inadequate => 'alert-triangle',
            self::NotCalculated => 'minus-circle',
        };
    }

    public function isAdequate(): bool
    {
        return $this === self::Adequate;
    }

    public function isAdequateOrBorderline(): bool
    {
        return in_array($this, [self::Adequate, self::Borderline], true);
    }
}
