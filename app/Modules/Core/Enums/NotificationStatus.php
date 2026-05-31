<?php

namespace App\Modules\Core\Enums;

enum NotificationStatus: string
{
    case Unread = 'unread';
    case Read = 'read';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::Unread => 'Não lida',
            self::Read => 'Lida',
            self::Archived => 'Arquivada',
        };
    }
}
