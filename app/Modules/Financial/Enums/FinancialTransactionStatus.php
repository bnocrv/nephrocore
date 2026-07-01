<?php

namespace App\Modules\Financial\Enums;

enum FinancialTransactionStatus: string
{
    case Pending = 'pending';
    case PartiallyPaid = 'partially_paid';
    case Paid = 'paid';
    case Overdue = 'overdue';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendente',self::PartiallyPaid => 'Parcialmente pago',self::Paid => 'Pago',self::Overdue => 'Vencido',self::Cancelled => 'Cancelado'
        };
    }
}
