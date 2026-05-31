<?php

namespace App\Modules\NursingChecklists\Enums;

enum NursingChecklistItemType: string
{
    case Checkbox = 'checkbox';
    case YesNo = 'yes_no';
    case Text = 'text';
    case Number = 'number';
    case Select = 'select';
    case VitalSign = 'vital_sign';
    case Confirmation = 'confirmation';

    public function label(): string
    {
        return match ($this) {
            self::Checkbox => 'Checkbox',
            self::YesNo => 'Sim/Não',
            self::Text => 'Texto',
            self::Number => 'Número',
            self::Select => 'Seleção',
            self::VitalSign => 'Sinal vital',
            self::Confirmation => 'Confirmação profissional',
        };
    }
}
