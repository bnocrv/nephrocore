<?php

namespace App\Modules\NursingSAE\NANDA\Enums;

enum NandaSuggestionStrength: string
{
    case Weak = 'weak';
    case Moderate = 'moderate';
    case Strong = 'strong';

    public function label(): string
    {
        return match ($this) {
            self::Weak => 'Fraca',self::Moderate => 'Moderada',self::Strong => 'Forte'
        };
    }

    public static function fromScore(float $score): self
    {
        return $score >= 60 ? self::Strong : ($score >= 35 ? self::Moderate : self::Weak);
    }
}
