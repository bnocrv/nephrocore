<?php

namespace App\Modules\Core\Enums;

enum NotificationChannel: string
{
    case Database = 'database';
    case Mail = 'mail';
    case Toast = 'toast';

    public function label(): string
    {
        return match ($this) {
            self::Database => 'Painel',
            self::Mail => 'Email',
            self::Toast => 'Toast',
        };
    }
}
