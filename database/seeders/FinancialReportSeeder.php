<?php

namespace Database\Seeders;

use App\Modules\Administration\Models\Unit;
use App\Modules\Financial\Enums\FinancialIndicatorCalculationType;
use App\Modules\Financial\Enums\FinancialKpiGroup;
use App\Modules\Financial\Enums\FinancialReportStatus;
use App\Modules\Financial\Enums\FinancialReportType;
use App\Modules\Financial\Models\FinancialReportRun;
use App\Modules\Financial\Models\FinancialReportTemplate;
use App\Modules\Financial\Models\FinancialStrategicIndicator;
use App\Modules\Financial\Services\FinancialKpiSnapshotService;
use Illuminate\Database\Seeder;

class FinancialReportSeeder extends Seeder
{
    public function run(): void
    {
        $types = [FinancialReportType::DreAdvanced, FinancialReportType::CashFlowProjected, FinancialReportType::AccountsPayable, FinancialReportType::AccountsReceivable, FinancialReportType::RevenueByPayer, FinancialReportType::CostBySession, FinancialReportType::GlossImpact, FinancialReportType::CostCenterAnalysis, FinancialReportType::MonthlyComparison, FinancialReportType::AnnualComparison, FinancialReportType::StrategicSummary];
        foreach ($types as $i => $type) {
            FinancialReportTemplate::query()->updateOrCreate(['unit_id' => null, 'code' => strtoupper($type->value)], ['name' => $type->label(), 'report_type' => $type, 'active' => true, 'default_filters' => ['month' => now()->month, 'year' => now()->year], 'visible_to_roles' => ['master', 'financial_manager', 'auditor'], 'sort_order' => $i + 1]);
        }$indicators = [['monthly_revenue', 'Receita mensal', FinancialKpiGroup::Revenue, FinancialIndicatorCalculationType::Sum], ['operational_margin', 'Margem operacional', FinancialKpiGroup::Profitability, FinancialIndicatorCalculationType::Percentage], ['average_session_cost', 'Custo médio por sessão HD', FinancialKpiGroup::DialysisCost, FinancialIndicatorCalculationType::Average], ['gloss_rate', 'Taxa de glosa', FinancialKpiGroup::Glosses, FinancialIndicatorCalculationType::Percentage], ['projected_cash_flow', 'Fluxo de caixa projetado', FinancialKpiGroup::CashFlow, FinancialIndicatorCalculationType::Sum]];
        foreach ($indicators as [$code,$name,$group,$calculation]) {
            FinancialStrategicIndicator::query()->updateOrCreate(['unit_id' => null, 'code' => $code], ['name' => $name, 'indicator_group' => $group, 'calculation_type' => $calculation, 'active' => true]);
        }$template = FinancialReportTemplate::query()->where('code', 'STRATEGIC_SUMMARY')->first();
        if ($template) {
            FinancialReportRun::query()->firstOrCreate(['template_id' => $template->id, 'title' => 'Resumo estratégico demonstrativo'], ['report_type' => FinancialReportType::StrategicSummary, 'status' => FinancialReportStatus::Generated, 'generated_at' => now(), 'summary_payload' => ['note' => 'Execução demonstrativa sem valores fictícios.']]);
        }Unit::query()->where('is_active', true)->each(fn (Unit $unit) => app(FinancialKpiSnapshotService::class)->generate($unit->id, today()));
    }
}
