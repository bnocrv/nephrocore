<?php

namespace App\Modules\Clinical\Enums;

enum ExamSampleType: string
{
    case Blood = 'blood';
    case Urine = 'urine';
    case Serum = 'serum';
    case Plasma = 'plasma';
    case Swab = 'swab';
    case Image = 'image';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Blood => 'Sangue',
            self::Urine => 'Urina',
            self::Serum => 'Soro',
            self::Plasma => 'Plasma',
            self::Swab => 'Swab',
            self::Image => 'Imagem',
            self::Other => 'Outro',
        };
    }
}
