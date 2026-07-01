<?php

namespace App\Modules\Financial\Enums;

enum FinancialCategoryType: string
{
    case Revenue = 'revenue';
    case Expense = 'expense';
    case Tax = 'tax';
    case Payroll = 'payroll';
    case Supply = 'supply';
    case Investment = 'investment';
    case Transfer = 'transfer';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Receita',self::Expense => 'Despesa',self::Tax => 'Imposto',self::Payroll => 'Folha',self::Supply => 'Insumos',self::Investment => 'Investimento',self::Transfer => 'Transferência',self::Other => 'Outro'
        };
    }
}
