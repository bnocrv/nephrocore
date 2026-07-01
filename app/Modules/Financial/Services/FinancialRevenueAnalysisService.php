<?php

namespace App\Modules\Financial\Services;

use App\Modules\Financial\Enums\FinancialTransactionStatus;
use App\Modules\Financial\Enums\FinancialTransactionType;
use App\Modules\Financial\Models\FinancialTransaction;
use App\Modules\InsuranceBilling\Models\InsuranceBillingBatch;
use App\Modules\Sus\Models\SusBilling;

class FinancialRevenueAnalysisService
{
    public function analyze(?int $unitId, int $month, int $year): array
    {
        $sus = (float) SusBilling::query()->whereHas('competency', fn ($q) => $q->where('month', $month)->where('year', $year))->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->sum('total_amount');
        $insurance = (float) InsuranceBillingBatch::query()->where('competence_month', $month)->where('competence_year', $year)->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->sum('total_amount');
        $financial = (float) FinancialTransaction::query()->where('transaction_type', FinancialTransactionType::Receivable->value)->where('status', FinancialTransactionStatus::Paid->value)->whereMonth('paid_at', $month)->whereYear('paid_at', $year)->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->sum('net_amount');

        return ['sus' => $sus, 'insurance' => $insurance, 'private_prepared' => max(0, $financial - $sus - $insurance), 'financial_received' => $financial, 'total_sources' => $sus + $insurance + max(0, $financial - $sus - $insurance)];
    }
}
