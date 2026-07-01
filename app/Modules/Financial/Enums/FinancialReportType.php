<?php

namespace App\Modules\Financial\Enums;

enum FinancialReportType: string
{
    case DreAdvanced = 'dre_advanced';
    case CashFlowProjected = 'cash_flow_projected';
    case AccountsPayable = 'accounts_payable';
    case AccountsReceivable = 'accounts_receivable';
    case RevenueByPayer = 'revenue_by_payer';
    case CostBySession = 'cost_by_session';
    case CostByPatient = 'cost_by_patient';
    case GlossImpact = 'gloss_impact';
    case CostCenterAnalysis = 'cost_center_analysis';
    case MonthlyComparison = 'monthly_comparison';
    case AnnualComparison = 'annual_comparison';
    case StrategicSummary = 'strategic_summary';

    public function label(): string
    {
        return match ($this) {
            self::DreAdvanced => 'DRE avançada',self::CashFlowProjected => 'Fluxo de caixa projetado',self::AccountsPayable => 'Contas a pagar',self::AccountsReceivable => 'Contas a receber',self::RevenueByPayer => 'Receita por fonte pagadora',self::CostBySession => 'Custo por sessão HD',self::CostByPatient => 'Custo por paciente',self::GlossImpact => 'Impacto de glosas',self::CostCenterAnalysis => 'Centros de custo',self::MonthlyComparison => 'Comparativo mensal',self::AnnualComparison => 'Comparativo anual',self::StrategicSummary => 'Resumo estratégico'
        };
    }
}
