<?php

namespace App\Modules\Financial\Services;

use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialKpiSnapshot;

class FinancialStrategicDashboardService
{
    public function __construct(private readonly FinancialIndicatorCalculationService $calculator, private readonly FinancialRevenueAnalysisService $revenue, private readonly FinancialGlossImpactAnalysisService $glosses, private readonly AuditLogger $audit) {}

    public function metrics(?int $unitId): array
    {
        $kpis = $this->calculator->calculate($unitId, now()->month, now()->year);
        $this->audit->info('financial_strategic_dashboard.viewed', null, ['unit_id' => $unitId]);

        return ['kpis' => $kpis, 'revenue_sources' => $this->revenue->analyze($unitId, now()->month, now()->year), 'glosses' => $this->glosses->analyze($unitId, now()->month, now()->year), 'history' => FinancialKpiSnapshot::query()->when($unitId, fn ($q) => $q->where('unit_id', $unitId))->latest('reference_date')->limit(30)->get()];
    }
}
