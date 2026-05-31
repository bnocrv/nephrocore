<?php

namespace App\Modules\Analytics\Services;

use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Models\AuditLog;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\HemodialysisSession;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\Inventory\Models\InventoryItem;
use App\Modules\Scheduling\Services\SchedulingSummaryService;

class AnalyticsDashboardService
{
    public function __construct(private readonly SchedulingSummaryService $scheduling) {}

    public function dashboard(): array
    {
        $unitId = (int) session('current_unit_id');
        $sessions = HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', today());
        $financial = FinancialTransaction::query()->forCurrentUnit()
            ->where('status', FinancialTransactionStatus::Paid->value)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year);

        return [
            'patientCount' => Patient::query()->forCurrentUnit()->active()->count(),
            'sessionsToday' => (clone $sessions)->count(),
            'sessionsInProgress' => (clone $sessions)->where('status', HemodialysisSessionStatus::InProgress->value)->count(),
            'completedSessionsToday' => (clone $sessions)->where('status', HemodialysisSessionStatus::Completed->value)->count(),
            'activeInventoryItems' => InventoryItem::query()->forCurrentUnit()->active()->count(),
            'monthlyRevenue' => (float) (clone $financial)->where('transaction_type', FinancialTransactionType::Receivable->value)->sum('net_amount'),
            'monthlyExpenses' => (float) (clone $financial)->whereIn('transaction_type', [
                FinancialTransactionType::Payable->value,
                FinancialTransactionType::Payroll->value,
                FinancialTransactionType::Reimbursement->value,
            ])->sum('net_amount'),
            'auditEvents24h' => AuditLog::query()->where('occurred_at', '>=', now()->subDay())->count(),
            'scheduling' => $this->scheduling->dashboard($unitId),
            'sessionStatusChart' => $this->sessionStatusChart($sessions),
            'cashFlowChart' => $this->cashFlowChart($unitId),
            'occupancyRate' => $this->occupancyRate(),
            'generatedAt' => now(),
        ];
    }

    private function sessionStatusChart($sessions): array
    {
        $statuses = [
            HemodialysisSessionStatus::Scheduled,
            HemodialysisSessionStatus::Waiting,
            HemodialysisSessionStatus::InProgress,
            HemodialysisSessionStatus::Completed,
        ];
        $values = collect($statuses)->map(fn (HemodialysisSessionStatus $status): array => [
            'label' => $status->label(),
            'value' => (clone $sessions)->where('status', $status->value)->count(),
        ]);
        $max = max(1, (int) $values->max('value'));

        return $values->map(fn (array $item): array => $item + ['percentage' => round($item['value'] / $max * 100)])->all();
    }

    private function cashFlowChart(int $unitId): array
    {
        $months = collect(range(5, 0))->map(fn (int $offset) => now()->subMonths($offset)->startOfMonth())->push(now()->startOfMonth());
        $values = $months->map(function ($month) use ($unitId): array {
            $base = FinancialTransaction::query()->where('unit_id', $unitId)
                ->where('status', FinancialTransactionStatus::Paid->value)
                ->whereYear('paid_at', $month->year)
                ->whereMonth('paid_at', $month->month);

            return [
                'label' => $month->translatedFormat('M'),
                'revenue' => (float) (clone $base)->where('transaction_type', FinancialTransactionType::Receivable->value)->sum('net_amount'),
                'expenses' => (float) (clone $base)->whereIn('transaction_type', [
                    FinancialTransactionType::Payable->value,
                    FinancialTransactionType::Payroll->value,
                    FinancialTransactionType::Reimbursement->value,
                ])->sum('net_amount'),
            ];
        });
        $max = max(1, (float) $values->max(fn (array $item): float => max($item['revenue'], $item['expenses'])));

        return $values->map(fn (array $item): array => $item + [
            'revenue_percentage' => round($item['revenue'] / $max * 100),
            'expenses_percentage' => round($item['expenses'] / $max * 100),
        ])->all();
    }

    private function occupancyRate(): float
    {
        $stations = DialysisStation::query()->forCurrentUnit()->active()->count();
        $occupied = DialysisStation::query()->forCurrentUnit()->active()->where('available', false)->count();

        return $stations > 0 ? round($occupied / $stations * 100, 1) : 0;
    }
}
