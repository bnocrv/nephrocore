<?php

namespace App\Modules\Financial\Services;

use App\Modules\Financial\Enums\FinancialCategoryType;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialTransaction;

class FinancialStrategicReportService
{
    public function __construct(private readonly FinancialCostAnalysisService $costs, private readonly FinancialRevenueAnalysisService $revenue, private readonly FinancialGlossImpactAnalysisService $glosses, private readonly FinancialComparativeAnalysisService $comparative, private readonly FinancialIndicatorCalculationService $indicators, private readonly FinancialForecastService $forecast) {}

    public function payload(FinancialReportType $type, array $filters): array
    {
        $unit = $filters['unit_id'] ?? session('current_unit_id');
        $month = (int) ($filters['month'] ?? now()->month);
        $year = (int) ($filters['year'] ?? now()->year);

        return ['report_type' => $type->value, 'label' => $type->label(), 'reference' => sprintf('%02d/%d', $month, $year), 'generated_at' => now()->toIso8601String(), 'data' => match ($type) {
            FinancialReportType::DreAdvanced => $this->dre($unit, $month, $year),FinancialReportType::CashFlowProjected => $this->cashFlow($unit),FinancialReportType::AccountsPayable => $this->accounts($unit, FinancialTransactionType::Payable),FinancialReportType::AccountsReceivable => $this->accounts($unit, FinancialTransactionType::Receivable),FinancialReportType::RevenueByPayer => $this->revenue->analyze($unit, $month, $year),FinancialReportType::CostBySession,FinancialReportType::CostByPatient => $this->costs->analyze($unit, $month, $year),FinancialReportType::GlossImpact => $this->glosses->analyze($unit, $month, $year),FinancialReportType::CostCenterAnalysis => $this->costCenters($unit, $month, $year),FinancialReportType::MonthlyComparison => $this->comparative->monthly($unit, $month, $year),FinancialReportType::AnnualComparison => $this->comparative->annual($unit, $year),FinancialReportType::StrategicSummary => $this->indicators->calculate($unit, $month, $year)
        }];
    }

    private function dre(?int $unit, int $month, int $year): array
    {
        $tx = FinancialTransaction::query()->validForDre()->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->when($unit, fn ($q) => $q->where('unit_id', $unit))->with('category')->get();
        $sources = $this->revenue->analyze($unit, $month, $year);
        $gloss = $this->glosses->analyze($unit, $month, $year);
        $sum = fn (array $types) => (float) $tx->filter(fn ($t) => in_array($t->category?->category_type, $types, true))->sum('net_amount');
        $expenses = $sum([FinancialCategoryType::Expense, FinancialCategoryType::Investment, FinancialCategoryType::Other, FinancialCategoryType::Payroll, FinancialCategoryType::Supply, FinancialCategoryType::Tax]);
        $result = $sources['total_sources'] - $gloss['confirmed_loss'] - $expenses;

        return ['gross_revenue' => $sources['total_sources'], 'sus_revenue' => $sources['sus'], 'insurance_revenue' => $sources['insurance'], 'glosses' => $gloss['confirmed_loss'], 'operational_expenses' => $expenses, 'supply_expenses' => $sum([FinancialCategoryType::Supply]), 'payroll_prepared' => $sum([FinancialCategoryType::Payroll]), 'operational_result' => $result, 'operational_margin' => $sources['total_sources'] ? round($result / $sources['total_sources'] * 100, 2) : 0];
    }

    private function cashFlow(?int $unit): array
    {
        return $this->forecast->forecast($unit) + ['overdue' => (float) FinancialTransaction::query()->where('status', FinancialTransactionStatus::Pending->value)->where('due_date', '<', today())->when($unit, fn ($q) => $q->where('unit_id', $unit))->sum('amount')];
    }

    private function accounts(?int $unit, FinancialTransactionType $type): array
    {
        return FinancialTransaction::query()->where('transaction_type', $type->value)->when($unit, fn ($q) => $q->where('unit_id', $unit))->with(['supplier', 'patient', 'costCenter'])->orderBy('due_date')->limit(250)->get()->map(fn ($t) => ['description' => $t->description, 'party' => $t->supplier?->name ?? $t->patient?->full_name ?? 'Não informado', 'due_date' => $t->due_date?->toDateString(), 'status' => $t->status->label(), 'cost_center' => $t->costCenter?->name, 'amount' => (float) $t->amount])->all();
    }

    private function costCenters(?int $unit, int $month, int $year): array
    {
        return FinancialTransaction::query()->validForDre()->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->when($unit, fn ($q) => $q->where('unit_id', $unit))->with('costCenter')->get()->groupBy(fn ($t) => $t->costCenter?->name ?? 'Sem centro')->map(fn ($rows, $name) => ['cost_center' => $name, 'total' => (float) $rows->sum('net_amount')])->values()->all();
    }
}
