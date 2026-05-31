<?php

namespace App\Modules\Clinical\Enums;

enum ExamCategory: string
{
    case Hematology = 'hematology';
    case Biochemistry = 'biochemistry';
    case Electrolytes = 'electrolytes';
    case Hormones = 'hormones';
    case Serology = 'serology';
    case Microbiology = 'microbiology';
    case Imaging = 'imaging';
    case Pathology = 'pathology';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Hematology => 'Hematologia',
            self::Biochemistry => 'Bioquímica',
            self::Electrolytes => 'Eletrólitos',
            self::Hormones => 'Hormônios',
            self::Serology => 'Sorologia',
            self::Microbiology => 'Microbiologia',
            self::Imaging => 'Imagem',
            self::Pathology => 'Patologia',
            self::Other => 'Outros',
        };
    }
}
