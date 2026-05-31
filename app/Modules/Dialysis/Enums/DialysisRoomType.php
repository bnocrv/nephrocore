<?php

namespace App\Modules\Dialysis\Enums;

enum DialysisRoomType: string
{
    case Hemodialysis = 'hemodialysis';
    case Isolation = 'isolation';
    case Emergency = 'emergency';
    case Preparation = 'preparation';
    case Recovery = 'recovery';
    case Storage = 'storage';
    case Administrative = 'administrative';

    public function label(): string
    {
        return match ($this) {
            self::Hemodialysis => 'Hemodiálise',
            self::Isolation => 'Isolamento',
            self::Emergency => 'Emergência',
            self::Preparation => 'Preparo',
            self::Recovery => 'Recuperação',
            self::Storage => 'Armazenamento',
            self::Administrative => 'Administrativo',
        };
    }
}
