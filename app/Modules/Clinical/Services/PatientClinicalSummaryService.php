<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use Illuminate\Support\Collection;

class PatientClinicalSummaryService
{
    public function summary(Patient $patient, ?User $user = null): array
    {
        $query = PatientTimelineEvent::query()->where('patient_id', $patient->id)->forCurrentUnit();

        if ($user && ! $user->hasPermission('patient_timeline.view_confidential')) {
            $query->where('visibility', '!=', 'confidential');
        }

        return [
            'latest' => (clone $query)->with('createdBy')->latestFirst()->limit(5)->get(),
            'important' => (clone $query)->important()->latestFirst()->limit(5)->get(),
            'pinned' => (clone $query)->pinned()->latestFirst()->limit(5)->get(),
            'critical_count' => (clone $query)->where('severity', 'critical')->count(),
            'alert_count' => (clone $query)->whereIn('event_type', ['alert', 'occurrence'])->count(),
        ];
    }

    public function recentCritical(int $limit = 5): Collection
    {
        return PatientTimelineEvent::query()
            ->with('patient')
            ->forCurrentUnit()
            ->where('severity', 'critical')
            ->latestFirst()
            ->limit($limit)
            ->get();
    }
}
