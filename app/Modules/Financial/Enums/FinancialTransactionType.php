<?php

namespace App\Modules\Financial\Enums;

enum FinancialTransactionType: string
{
    case Payable = 'payable';
    case Receivable = 'receivable';
    case Transfer = 'transfer';
    case Adjustment = 'adjustment';
    case Payroll = 'payroll';
    case Reimbursement = 'reimbursement';

    public function label(): string
    {
        return match ($this) {
            self::Payable => 'Conta a pagar',self::Receivable => 'Conta a receber',self::Transfer => 'Transferência',self::Adjustment => 'Ajuste',self::Payroll => 'Folha',self::Reimbursement => 'Reembolso'
        };
    }
}
