<?php

namespace App\Modules\NursingSAE\NIC\Enums;

enum NicPrescriptionShift: string
{
    case Morning = 'morning';
    case Afternoon = 'afternoon';
    case Night = 'night';
    case All = 'all';
    case PreSession = 'pre_session';
    case IntraSession = 'intra_session';
    case PostSession = 'post_session';

    public function label(): string
    {
        return match ($this) {
            self::Morning => 'Manhã',self::Afternoon => 'Tarde',self::Night => 'Noite',self::All => 'Todos',self::PreSession => 'Pré sessão',self::IntraSession => 'Intra sessão',self::PostSession => 'Pós sessão'
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
