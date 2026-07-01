<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialKpiSnapshot;
use Carbon\CarbonInterface;

class FinancialKpiSnapshotService
{
    public function __construct(private readonly FinancialIndicatorCalculationService $calculator, private readonly AuditLogger $audit, private readonly FinancialStrategicNotificationService $notifications) {}

    public function generate(?int $unitId, CarbonInterface $date, ?User $actor = null): array
    {
        $items = $this->calculator->calculate($unitId, (int) $date->month, (int) $date->year);
        $snapshots = [];
        foreach ($items as $item) {
            $snapshots[] = FinancialKpiSnapshot::query()->updateOrCreate(['unit_id' => $unitId, 'reference_date' => $date->toDateString(), 'kpi_code' => $item['code']], ['reference_month' => $date->month, 'reference_year' => $date->year, 'kpi_name' => $item['name'], 'kpi_group' => $item['group'], 'value' => $item['value'], 'previous_value' => $item['previous'], 'variation_percent' => $item['variation_percent'], 'target_value' => $item['target'], 'status' => $item['status'], 'generated_at' => now(), 'generated_by' => $actor?->id]);
        }$this->notifications->notifyCriticalKpis($items, $unitId);
        $this->audit->info('financial_kpi.snapshot_generated', null, ['unit_id' => $unitId, 'reference_month' => $date->month, 'reference_year' => $date->year, 'generated_by' => $actor?->id, 'count' => count($snapshots)]);

        return $snapshots;
    }
}
