<?php

namespace App\Modules\NursingChecklists\Services;

use App\Modules\NursingChecklists\Enums\NursingChecklistItemStatus;
use App\Modules\NursingChecklists\Enums\NursingChecklistRunStatus;
use App\Modules\NursingChecklists\Models\NursingChecklistRun;

class NursingChecklistSummaryService
{
    public function overview(): array
    {
        return [
            'pending' => NursingChecklistRun::query()->forCurrentUnit()->whereIn('status', [NursingChecklistRunStatus::Pending->value, NursingChecklistRunStatus::InProgress->value])->count(),
            'blocked' => NursingChecklistRun::query()->forCurrentUnit()->blocked()->count(),
            'critical_failures' => NursingChecklistRun::query()->forCurrentUnit()->whereHas('runItems', fn ($query) => $query->where('status', NursingChecklistItemStatus::Failed->value)->whereHas('templateItem', fn ($query) => $query->where('blocks_completion', true)))->count(),
            'completed_today' => NursingChecklistRun::query()->forCurrentUnit()->completed()->whereDate('completed_at', today())->count(),
        ];
    }
}
