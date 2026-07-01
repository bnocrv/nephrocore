<?php

namespace App\Modules\Financial\Services;

use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialTransaction;

class FinancialForecastService
{
    public function forecast(?int $unitId = null): array
    {
        $base = FinancialTransaction::query()->where('status', FinancialTransactionStatus::Pending->value)->whereBetween('due_date', [today(), today()->addDays(30)])->when($unitId, fn ($q) => $q->where('unit_id', $unitId));
        $in = (clone $base)->where('transaction_type', FinancialTransactionType::Receivable->value)->sum('net_amount');
        $out = (clone $base)->whereIn('transaction_type', [FinancialTransactionType::Payable->value, FinancialTransactionType::Payroll->value, FinancialTransactionType::Reimbursement->value])->sum('net_amount');

        return ['inflows_30_days' => (float) $in, 'outflows_30_days' => (float) $out, 'net_30_days' => (float) $in - (float) $out];
    }
}
