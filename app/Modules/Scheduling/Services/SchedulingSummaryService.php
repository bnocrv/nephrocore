<?php

namespace App\Modules\Scheduling\Services;

use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Enums\SchedulingSuggestionStatus;
use App\Modules\Scheduling\Models\SchedulingConflict;
use App\Modules\Scheduling\Models\SchedulingSuggestion;

class SchedulingSummaryService
{
    public function dashboard(?int $unitId = null): array
    {
        $conflicts = SchedulingConflict::query()->when($unitId, fn ($query) => $query->where('unit_id', $unitId));
        $suggestions = SchedulingSuggestion::query()->when($unitId, fn ($query) => $query->where('unit_id', $unitId));

        return [
            'open_conflicts' => (clone $conflicts)->where('status', SchedulingConflictStatus::Open->value)->count(),
            'critical_conflicts' => (clone $conflicts)->where('status', SchedulingConflictStatus::Open->value)->where('severity', SchedulingSeverity::Critical->value)->count(),
            'pending_suggestions' => (clone $suggestions)->where('status', SchedulingSuggestionStatus::Generated->value)->count(),
            'recent_overrides' => (clone $conflicts)->where('status', SchedulingConflictStatus::Overridden->value)->where('resolved_at', '>=', now()->subDays(7))->count(),
            'recurrence_problems' => (clone $conflicts)->where('conflict_type', 'invalid_recurrence')->where('status', SchedulingConflictStatus::Open->value)->count(),
            'unavailable_resources' => (clone $conflicts)->whereIn('conflict_type', ['room_unavailable', 'station_unavailable', 'machine_unavailable'])->where('status', SchedulingConflictStatus::Open->value)->count(),
        ];
    }
}
