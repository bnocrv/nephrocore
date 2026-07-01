<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Support\Collection;

class HemodialysisSessionSummaryService
{
    public function summary(?string $date = null): array
    {
        $date ??= now()->toDateString();
        $base = HemodialysisSession::query()->forCurrentUnit()->whereDate('session_date', $date);

        return ['today' => (clone $base)->count(), 'waiting' => (clone $base)->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value])->count(), 'in_progress' => (clone $base)->inProgress()->count(), 'completed' => (clone $base)->completed()->count(), 'with_incident' => (clone $base)->withIncidents()->count(), 'review' => (clone $base)->requiringMedicalReview()->count()];
    }

    public function board(?string $date = null): Collection
    {
        $date ??= now()->toDateString();

        return DialysisRoom::query()->with(['stations.machine', 'stations.hemodialysisSessions' => fn ($q) => $q->with(['patient', 'machine', 'incidents'])->whereDate('session_date', $date)->whereIn('status', [HemodialysisSessionStatus::Scheduled->value, HemodialysisSessionStatus::Waiting->value, HemodialysisSessionStatus::InProgress->value, HemodialysisSessionStatus::Completed->value])->latest('started_at')])->forCurrentUnit()->orderBy('sort_order')->get();
    }
}
