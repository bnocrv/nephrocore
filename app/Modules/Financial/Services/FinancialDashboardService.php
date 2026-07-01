<?php

namespace App\Modules\Financial\Services;

use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialAccount;
use App\Modules\Financial\Models\FinancialCashFlow;
use App\Modules\Financial\Models\FinancialTransaction;

class FinancialDashboardService
{
    public function metrics(?int $unitId = null): array
    {
        $tx = FinancialTransaction::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $monthPaid = (clone $tx)->where('status', FinancialTransactionStatus::Paid->value)->whereMonth('paid_at', now()->month)->whereYear('paid_at', now()->year);
        $revenue = (clone $monthPaid)->where('transaction_type', FinancialTransactionType::Receivable->value)->sum('net_amount');
        $expenses = (clone $monthPaid)->whereIn('transaction_type', [FinancialTransactionType::Payable->value, FinancialTransactionType::Payroll->value, FinancialTransactionType::Reimbursement->value])->sum('net_amount');

        return ['operational_balance' => (float) FinancialAccount::query()->when($unitId, fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))->sum('balance'), 'overdue_payables' => (clone $tx)->where('status', FinancialTransactionStatus::Pending->value)->where('due_date', '<', today())->count(), 'monthly_expenses' => (float) $expenses, 'monthly_revenue' => (float) $revenue, 'financial_forecast' => (float) app(FinancialForecastService::class)->forecast($unitId)['net_30_days'], 'estimated_profit' => (float) $revenue - (float) $expenses, 'recent_flows' => FinancialCashFlow::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->latest('occurred_at')->limit(10)->get(), 'accounts' => FinancialAccount::query()->when($unitId, fn ($q) => $q->where(fn ($q) => $q->whereNull('unit_id')->orWhere('unit_id', $unitId)))->get()];
    }
}
