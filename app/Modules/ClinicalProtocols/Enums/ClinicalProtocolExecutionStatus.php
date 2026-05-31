<?php

namespace App\Modules\ClinicalProtocols\Enums;

enum ClinicalProtocolExecutionStatus: string
{
    case Evaluated = 'evaluated';
    case NotTriggered = 'not_triggered';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Evaluated => 'Avaliado',
            self::NotTriggered => 'Não disparado',
            self::PendingApproval => 'Pendente aprovação',
            self::Approved => 'Aprovado',
            self::Rejected => 'Rejeitado',
            self::Completed => 'Concluído',
            self::Cancelled => 'Cancelado',
        };
    }
}
