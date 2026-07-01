<?php

namespace App\Modules\Financial\Enums;

enum FinancialKpiGroup: string
{
    case Revenue = 'revenue';
    case Expense = 'expense';
    case CashFlow = 'cash_flow';
    case Profitability = 'profitability';
    case Billing = 'billing';
    case Glosses = 'glosses';
    case Inventory = 'inventory';
    case DialysisCost = 'dialysis_cost';
    case OperationalEfficiency = 'operational_efficiency';

    public function label(): string
    {
        return match ($this) {
            self::Revenue => 'Receitas',self::Expense => 'Despesas',self::CashFlow => 'Fluxo de caixa',self::Profitability => 'Rentabilidade',self::Billing => 'Faturamento',self::Glosses => 'Glosas',self::Inventory => 'Estoque',self::DialysisCost => 'Custo dialítico',self::OperationalEfficiency => 'Eficiência operacional'
        };
    }
}
