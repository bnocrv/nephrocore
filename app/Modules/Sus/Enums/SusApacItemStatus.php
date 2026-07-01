<?php

namespace App\Modules\Sus\Enums;

enum SusApacItemStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Exported = 'exported';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',self::Approved => 'Aprovado',self::Rejected => 'Rejeitado',self::Exported => 'Exportado'
        };
    }
}
