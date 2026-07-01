<?php

namespace App\Modules\Financial\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Financial\Models\FinancialCostCenter;
use Illuminate\Http\Request;

class FinancialCostCenterService
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function create(array $data, User $actor, ?Request $request = null): FinancialCostCenter
    {
        $center = FinancialCostCenter::query()->create($data + ['unit_id' => $data['unit_id'] ?? session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->info('financial.cost_center_created', $center, ['unit_id' => $center->unit_id, 'cost_center_id' => $center->id], $request);

        return $center;
    }
}
