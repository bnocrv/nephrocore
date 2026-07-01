<?php

namespace App\Modules\Financial\Services;

use App\Modules\Financial\Models\FinancialCashFlow;
use App\Modules\Financial\Models\FinancialTransaction;

class FinancialSearchService
{
    public function transactions(array $filters = [])
    {
        return FinancialTransaction::query()->with(['account', 'category', 'costCenter', 'patient', 'supplier'])->forCurrentUnit()->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))->latest('due_date')->paginate(20)->withQueryString();
    }

    public function cashFlows(array $filters = [])
    {
        return FinancialCashFlow::query()->with(['transaction', 'account'])->forCurrentUnit()->latest('occurred_at')->paginate(25)->withQueryString();
    }
}
