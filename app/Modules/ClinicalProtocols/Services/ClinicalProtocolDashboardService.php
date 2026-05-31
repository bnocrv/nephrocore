<?php

namespace App\Modules\ClinicalProtocols\Services;

use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolExecutionStatus;
use App\Modules\ClinicalProtocols\Enums\ClinicalProtocolTaskStatus;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolExecution;
use App\Modules\ClinicalProtocols\Models\ClinicalProtocolTask;

class ClinicalProtocolDashboardService
{
    public function metrics(): array
    {
        return [
            'triggered' => ClinicalProtocolExecution::query()->count(),
            'pending_approval' => ClinicalProtocolExecution::query()->where('status', ClinicalProtocolExecutionStatus::PendingApproval->value)->count(),
            'approved' => ClinicalProtocolExecution::query()->where('status', ClinicalProtocolExecutionStatus::Approved->value)->count(),
            'rejected' => ClinicalProtocolExecution::query()->where('status', ClinicalProtocolExecutionStatus::Rejected->value)->count(),
            'open_tasks' => ClinicalProtocolTask::query()->whereIn('status', [ClinicalProtocolTaskStatus::Open->value, ClinicalProtocolTaskStatus::InProgress->value])->count(),
            'overdue_tasks' => ClinicalProtocolTask::query()->whereIn('status', [ClinicalProtocolTaskStatus::Open->value, ClinicalProtocolTaskStatus::InProgress->value])->whereDate('due_date', '<', now()->toDateString())->count(),
        ];
    }
}
