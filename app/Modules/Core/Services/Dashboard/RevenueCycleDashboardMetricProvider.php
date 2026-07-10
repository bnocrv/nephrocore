<?php

namespace App\Modules\Core\Services\Dashboard;

use App\Models\User;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\Financial\Services\FinancialIndicatorCalculationService;
use App\Modules\InsuranceBilling\Services\InsuranceBillingDashboardService;
use App\Modules\Sus\Services\SusDashboardService;
use Illuminate\Support\Collection;

class RevenueCycleDashboardMetricProvider
{
    public function metricsFor(User $user): array
    {
        $financialKpis = $this->financialKpisFor($user);
        $susMetrics = $this->susDashboardMetrics();
        $insuranceBillingMetrics = $this->insuranceBillingMetrics();

        return [
            ['key' => 'financial_operational_balance', 'title' => 'Saldo operacional', 'value' => 'R$ '.number_format(class_exists(FinancialAccount::class) ? FinancialAccount::query()->sum('balance') : 0, 0, ',', '.'), 'variation' => 'real', 'description' => 'Saldo consolidado das contas financeiras.', 'icon' => 'wallet', 'tone' => 'emerald', 'permission' => 'financial.dashboard'],
            ['key' => 'financial_overdue', 'title' => 'Contas vencidas', 'value' => (string) (class_exists(FinancialTransaction::class) ? FinancialTransaction::query()->where('status', 'pending')->whereDate('due_date', '<', today())->count() : 0), 'variation' => 'financeiro', 'description' => 'Transações pendentes com vencimento ultrapassado.', 'icon' => 'calendar-x', 'tone' => 'red', 'permission' => 'financial_transactions.view'],
            ['key' => 'financial_monthly_revenue', 'title' => 'Receitas do mês', 'value' => 'R$ '.number_format(class_exists(FinancialTransaction::class) ? FinancialTransaction::query()->where('transaction_type', 'receivable')->where('status', 'paid')->whereMonth('paid_at', now()->month)->sum('net_amount') : 0, 0, ',', '.'), 'variation' => 'mês', 'description' => 'Receitas recebidas no mês corrente.', 'icon' => 'trending-up', 'tone' => 'emerald', 'permission' => 'financial.dashboard'],
            ['key' => 'financial_monthly_expenses', 'title' => 'Despesas do mês', 'value' => 'R$ '.number_format(class_exists(FinancialTransaction::class) ? FinancialTransaction::query()->whereIn('transaction_type', ['payable', 'payroll', 'reimbursement'])->where('status', 'paid')->whereMonth('paid_at', now()->month)->sum('net_amount') : 0, 0, ',', '.'), 'variation' => 'mês', 'description' => 'Despesas pagas no mês corrente.', 'icon' => 'trending-down', 'tone' => 'amber', 'permission' => 'financial.dashboard'],
            ['key' => 'financial_operational_margin', 'title' => 'Margem operacional', 'value' => number_format((float) ($financialKpis['operational_margin']['value'] ?? 0), 1, ',', '.').'%', 'variation' => 'estratégico', 'description' => 'Margem operacional consolidada da competência.', 'icon' => 'percent', 'tone' => 'emerald', 'permission' => 'financial_strategic_dashboard.view'],
            ['key' => 'financial_session_cost', 'title' => 'Custo médio sessão HD', 'value' => 'R$ '.number_format((float) ($financialKpis['average_session_cost']['value'] ?? 0), 2, ',', '.'), 'variation' => 'consumo real', 'description' => 'Custo médio com materiais e medicamentos por sessão.', 'icon' => 'activity', 'tone' => 'blue', 'permission' => 'financial_analysis.costs'],
            ['key' => 'financial_gloss_rate', 'title' => 'Taxa de glosa', 'value' => number_format((float) ($financialKpis['gloss_rate']['value'] ?? 0), 1, ',', '.').'%', 'variation' => 'faturamento', 'description' => 'Impacto proporcional das glosas da competência.', 'icon' => 'shield-alert', 'tone' => 'amber', 'permission' => 'financial_analysis.glosses'],
            ['key' => 'financial_gloss_recovery', 'title' => 'Recuperação de glosa', 'value' => number_format((float) ($financialKpis['gloss_recovery_rate']['value'] ?? 0), 1, ',', '.').'%', 'variation' => 'recursos', 'description' => 'Percentual recuperado após glosas.', 'icon' => 'trending-up', 'tone' => 'emerald', 'permission' => 'financial_analysis.glosses'],
            ['key' => 'financial_projected_flow', 'title' => 'Fluxo projetado', 'value' => 'R$ '.number_format((float) ($financialKpis['projected_cash_flow']['value'] ?? 0), 2, ',', '.'), 'variation' => '30 dias', 'description' => 'Saldo previsto para os próximos 30 dias.', 'icon' => 'wallet', 'tone' => 'blue', 'permission' => 'financial_strategic_dashboard.view'],
            ['key' => 'monthly_billing', 'title' => 'Faturamento Mensal', 'value' => 'R$ 842k', 'variation' => '+6,4%', 'description' => 'Receita consolidada do ciclo financeiro.', 'icon' => 'receipt', 'tone' => 'slate', 'permission' => 'billing.view'],
            ['key' => 'sus_open_competencies', 'title' => 'Competências SUS abertas', 'value' => (string) ($susMetrics['open_competencies'] ?? 0), 'variation' => 'real', 'description' => 'Competências SUS em produção.', 'icon' => 'calendar-check', 'tone' => 'emerald', 'permission' => 'sus.dashboard'],
            ['key' => 'sus_pending_sessions', 'title' => 'Sessões SUS pendentes', 'value' => (string) ($susMetrics['pending_sessions'] ?? 0), 'variation' => 'HD', 'description' => 'Sessões concluídas ainda sem produção APAC vinculada.', 'icon' => 'file-warning', 'tone' => 'amber', 'permission' => 'sus.dashboard'],
            ['key' => 'sus_open_glosses', 'title' => 'Glosas SUS abertas', 'value' => (string) ($susMetrics['open_glosses'] ?? 0), 'variation' => 'real', 'description' => 'Glosas aguardando revisão ou resolução.', 'icon' => 'shield-alert', 'tone' => 'red', 'permission' => 'sus.dashboard'],
            ['key' => 'insurance_billing_open_batches', 'title' => 'Lotes convênios abertos', 'value' => (string) ($insuranceBillingMetrics['open_batches'] ?? 0), 'variation' => 'TISS', 'description' => 'Lotes de convênio em processamento.', 'icon' => 'file-text', 'tone' => 'blue', 'permission' => 'insurance_billing.dashboard'],
        ];
    }

    private function financialKpisFor(User $user): Collection
    {
        if (! $this->userCanViewFinancialKpis($user)) {
            return collect();
        }

        return collect(app(FinancialIndicatorCalculationService::class)->calculate(
            session('current_unit_id'),
            now()->month,
            now()->year
        ))->keyBy('code');
    }

    private function userCanViewFinancialKpis(User $user): bool
    {
        return $user->hasPermission('financial_strategic_dashboard.view')
            || $user->hasPermission('financial_analysis.costs')
            || $user->hasPermission('financial_analysis.glosses');
    }

    private function susDashboardMetrics(): array
    {
        try {
            return app(SusDashboardService::class)->metrics(session('current_unit_id'));
        } catch (\Throwable) {
            return [];
        }
    }

    private function insuranceBillingMetrics(): array
    {
        try {
            return app(InsuranceBillingDashboardService::class)->metrics(session('current_unit_id'));
        } catch (\Throwable) {
            return [];
        }
    }
}
