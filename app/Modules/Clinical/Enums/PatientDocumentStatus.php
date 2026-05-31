<?php

namespace App\Modules\Clinical\Enums;

enum PatientDocumentStatus: string
{
    case PendingReview = 'pending_review';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::PendingReview => 'Pendente de revisão',
            self::Approved => 'Aprovado',
            self::Rejected => 'Rejeitado',
            self::Expired => 'Vencido',
            self::Archived => 'Arquivado',
        };
    }
}
