<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\HealthcareProfessional;
use Carbon\Carbon;

class ProfessionalWorkloadService
{
    public function summary(HealthcareProfessional $p, ?Carbon $from = null, ?Carbon $to = null): array
    {
        $from ??= now()->startOfWeek();
        $to ??= now()->endOfWeek();
        $shifts = $p->rosterShifts()->whereBetween('starts_at', [$from, $to])->with('attendanceRecord')->get();

        return ['professional' => $p, 'from' => $from, 'to' => $to, 'scheduled_minutes' => $shifts->sum(fn ($s) => $s->starts_at->diffInMinutes($s->ends_at)), 'worked_minutes' => $shifts->sum(fn ($s) => (int) ($s->attendanceRecord?->worked_minutes ?? 0)), 'completed_shifts' => $shifts->where('status', 'completed')->count(), 'absences' => $shifts->where('status', 'missed')->count(), 'shifts' => $shifts];
    }
}
