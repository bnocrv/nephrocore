<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Financial\Models\FinancialReportRun;
use App\Modules\Financial\Notifications\FinancialStrategicAlertNotification;

class FinancialStrategicNotificationService
{
    public function notifyCriticalKpis(array $kpis, ?int $unitId): void
    {
        $items = collect($kpis)->keyBy('code');
        $alerts = [];
        if (($items['operational_margin']['value'] ?? 0) < 0) {
            $alerts[] = ['Margem operacional crítica', 'A margem operacional da competência está negativa.', 'critical'];
        }if (($items['gloss_rate']['value'] ?? 0) > 5) {
            $alerts[] = ['Glosas acima do limite', 'A taxa de glosa ultrapassou 5%.', 'attention'];
        }if (($items['overdue_accounts']['value'] ?? 0) > 0) {
            $alerts[] = ['Contas vencidas', 'Existem contas vencidas pendentes.', 'attention'];
        }if (($items['average_session_cost']['value'] ?? 0) > ($items['average_session_cost']['target'] ?? 500)) {
            $alerts[] = ['Custo por sessão acima da meta', 'O custo médio por sessão HD ultrapassou a meta configurada.', 'attention'];
        }if (($items['projected_cash_flow']['value'] ?? 0) < 0) {
            $alerts[] = ['Fluxo projetado negativo', 'O fluxo de caixa projetado para 30 dias está negativo.', 'critical'];
        }foreach ($alerts as [$title,$message,$severity]) {
            $this->recipients()->each->notify(new FinancialStrategicAlertNotification($title, $message, $severity, ['unit_id' => $unitId]));
        }
    }

    public function notifyMonthlyReport(FinancialReportRun $run): void
    {
        $this->recipients()->each->notify(new FinancialStrategicAlertNotification('Relatório financeiro gerado', "{$run->title} foi gerado e está disponível para consulta.", 'info', ['unit_id' => $run->unit_id, 'report_run_id' => $run->id]));
    }

    private function recipients()
    {
        return User::query()->whereIn('role', ['master', 'financial_manager'])->where(fn ($q) => $q->where('is_active', true)->orWhere('active', true))->get();
    }
}
