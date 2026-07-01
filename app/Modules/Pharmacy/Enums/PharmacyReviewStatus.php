<?php

namespace App\Modules\Pharmacy\Enums;

enum PharmacyReviewStatus: string
{
    case Pending = 'pending';
    case Reviewed = 'reviewed';
    case Approved = 'approved';
    case ApprovedWithAlerts = 'approved_with_alerts';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',self::Reviewed => 'Revisado',self::Approved => 'Aprovado',self::ApprovedWithAlerts => 'Aprovado com alertas',self::Rejected => 'Rejeitado',self::Cancelled => 'Cancelado'
        };
    }
}
