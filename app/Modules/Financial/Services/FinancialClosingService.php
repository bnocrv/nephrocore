<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialDreSnapshot;
use Illuminate\Http\Request;

class FinancialClosingService
{
    public function __construct(private readonly FinancialDreService $dre, private readonly AuditLogger $audit) {}

    public function monthly(int $month, int $year, ?int $unitId, User $actor, ?Request $request = null): FinancialDreSnapshot
    {
        $snapshot = $this->dre->generate($month, $year, $unitId, $actor, $request);
        $snapshot->forceFill(['metadata' => array_merge($snapshot->metadata ?? [], ['closed' => true, 'closed_at' => now()->toISOString(), 'closed_by' => $actor->id])])->save();
        $this->audit->critical('financial.monthly_closed', $snapshot, ['unit_id' => $unitId, 'month' => $month, 'year' => $year, 'snapshot_id' => $snapshot->id], $request);

        return $snapshot->refresh();
    }
}
