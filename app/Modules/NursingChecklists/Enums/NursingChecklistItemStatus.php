<?php

namespace App\Modules\NursingChecklists\Enums;

enum NursingChecklistItemStatus: string
{
    case Pending = 'pending';
    case Completed = 'completed';
    case Failed = 'failed';
    case NotApplicable = 'not_applicable';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',
            self::Completed => 'Concluído',
            self::Failed => 'Falhou',
            self::NotApplicable => 'Não se aplica',
        };
    }
}
