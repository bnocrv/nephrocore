<?php

namespace App\Modules\Dialysis\Enums;

enum IndicatorCalculationTrigger: string
{
    case Automatic = 'automatic';
    case ManualTrigger = 'manual_trigger';
    case OnSessionClose = 'on_session_close';

    public function label(): string
    {
        return match ($this) {
            self::Automatic => 'Automático',
            self::ManualTrigger => 'Disparo manual',
            self::OnSessionClose => 'Encerramento da sessão',
        };
    }
}
