<?php

namespace App\Modules\Financial\Services;

use App\Modules\Financial\Enums\FinancialKpiGroup;
use App\Modules\Financial\Enums\FinancialKpiStatus;
use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialTransaction;
use Carbon\CarbonImmutable;

class FinancialIndicatorCalculationService
{
    public function __construct(private readonly FinancialCostAnalysisService $costs, private readonly FinancialRevenueAnalysisService $revenue, private readonly FinancialGlossImpactAnalysisService $glosses, private readonly FinancialForecastService $forecast) {}

    public function calculate(?int $unitId, int $month, int $year): array
    {
        $date = CarbonImmutable::create($year, $month, 1);
        $previous = $date->subMonth();
        $tx = fn (int $m, int $y) => FinancialTransaction::query()->where('status', FinancialTransactionStatus::Paid->value)->whereMonth('paid_at', $m)->whereYear('paid_at', $y)->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $revenue = (float) $tx($month, $year)->where('transaction_type', FinancialTransactionType::Receivable->value)->sum('net_amount');
        $expense = (float) $tx($month, $year)->whereIn('transaction_type', [FinancialTransactionType::Payable->value, FinancialTransactionType::Payroll->value, FinancialTransactionType::Reimbursement->value])->sum('net_amount');
        $previousRevenue = (float) $tx($previous->month, $previous->year)->where('transaction_type', FinancialTransactionType::Receivable->value)->sum('net_amount');
        $previousExpense = (float) $tx($previous->month, $previous->year)->whereIn('transaction_type', [FinancialTransactionType::Payable->value, FinancialTransactionType::Payroll->value, FinancialTransactionType::Reimbursement->value])->sum('net_amount');
        $cost = $this->costs->analyze($unitId, $month, $year);
        $sources = $this->revenue->analyze($unitId, $month, $year);
        $gloss = $this->glosses->analyze($unitId, $month, $year);
        $overdue = (float) FinancialTransaction::query()->where('status', FinancialTransactionStatus::Pending->value)->where('due_date', '<', today())->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->sum('amount');
        $projected = (float) $this->forecast->forecast($unitId)['net_30_days'];
        $sessionCount = max(1, (int) $cost['completed_sessions']);

        return [
            $this->kpi('monthly_revenue', 'Receita mensal', FinancialKpiGroup::Revenue, $revenue, $previousRevenue), $this->kpi('monthly_expense', 'Despesa mensal', FinancialKpiGroup::Expense, $expense, $previousExpense, false), $this->kpi('operational_margin', 'Margem operacional', FinancialKpiGroup::Profitability, $revenue ? ($revenue - $expense) / $revenue * 100 : 0, null, true, 10), $this->kpi('average_session_cost', 'Custo médio por sessão HD', FinancialKpiGroup::DialysisCost, $cost['average_cost_per_session'], null, false, 500), $this->kpi('average_patient_cost', 'Custo médio por paciente', FinancialKpiGroup::DialysisCost, $cost['average_cost_per_patient']), $this->kpi('revenue_per_session', 'Receita por sessão', FinancialKpiGroup::Revenue, $sources['total_sources'] / $sessionCount), $this->kpi('gloss_rate', 'Taxa de glosa', FinancialKpiGroup::Glosses, $sources['total_sources'] ? $gloss['glossed'] / $sources['total_sources'] * 100 : 0, null, false, 5), $this->kpi('gloss_recovery_rate', 'Taxa de recuperação de glosa', FinancialKpiGroup::Glosses, $gloss['recovery_rate'], null, true, 70), $this->kpi('inventory_consumed', 'Estoque consumido no mês', FinancialKpiGroup::Inventory, $cost['total_consumption_cost']), $this->kpi('overdue_accounts', 'Contas vencidas', FinancialKpiGroup::CashFlow, $overdue, null, false, 0), $this->kpi('projected_cash_flow', 'Fluxo de caixa projetado', FinancialKpiGroup::CashFlow, $projected, null, true, 0), $this->kpi('monthly_revenue_variation', 'Variação mensal de receita', FinancialKpiGroup::Revenue, $this->variation($revenue, $previousRevenue), $previousRevenue), $this->kpi('monthly_expense_variation', 'Variação mensal de despesa', FinancialKpiGroup::Expense, $this->variation($expense, $previousExpense), $previousExpense, false)];
    }

    public function variation(float $current, float $previous): float
    {
        return $previous == 0 ? ($current == 0 ? 0 : 100) : round(($current - $previous) / abs($previous) * 100, 2);
    }

    private function kpi(string $code, string $name, FinancialKpiGroup $group, float $value, ?float $previous = null, bool $higherIsBetter = true, ?float $target = null): array
    {
        $status = $target === null ? FinancialKpiStatus::Neutral : ($higherIsBetter ? ($value >= $target ? FinancialKpiStatus::Good : FinancialKpiStatus::Attention) : ($value <= $target ? FinancialKpiStatus::Good : FinancialKpiStatus::Attention));

        return compact('code', 'name', 'group', 'value', 'previous', 'target', 'status') + ['variation_percent' => $previous === null ? null : $this->variation($value, $previous)];
    }
}
