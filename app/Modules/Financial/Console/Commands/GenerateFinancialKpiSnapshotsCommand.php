<?php

namespace App\Modules\Financial\Console\Commands;

use App\Modules\Administration\Models\Unit;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Services\FinancialKpiSnapshotService;
use Illuminate\Console\Command;
use Throwable;

class GenerateFinancialKpiSnapshotsCommand extends Command
{
    protected $signature = 'financial:generate-kpi-snapshots {--unit=} {--date=}';

    protected $description = 'Calcula e preserva snapshots históricos dos KPIs financeiros estratégicos.';

    public function handle(FinancialKpiSnapshotService $service, AuditLogger $audit): int
    {
        $date = $this->option('date') ? now()->parse($this->option('date')) : today();
        $units = $this->option('unit') ? [(int) $this->option('unit')] : Unit::query()->where('is_active', true)->pluck('id')->all();
        foreach ($units as $unitId) {
            try {
                $snapshots = $service->generate($unitId, $date);
                $this->info("Unidade {$unitId}: ".count($snapshots).' KPIs gerados.');
            } catch (Throwable $e) {
                $audit->failed('financial_kpi.snapshot_generation_failed', null, ['unit_id' => $unitId, 'error' => $e->getMessage()]);
                $this->error("Unidade {$unitId}: {$e->getMessage()}");

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }
}
