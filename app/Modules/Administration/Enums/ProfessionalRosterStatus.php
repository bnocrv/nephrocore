<?php

namespace App\Modules\Administration\Enums;

enum ProfessionalRosterStatus: string
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Published = 'published';
    case Archived = 'archived';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Rascunho',self::PendingApproval => 'Aguardando aprovação',self::Approved => 'Aprovada',self::Published => 'Publicada',self::Archived => 'Arquivada',self::Cancelled => 'Cancelada'
        };
    }
}
