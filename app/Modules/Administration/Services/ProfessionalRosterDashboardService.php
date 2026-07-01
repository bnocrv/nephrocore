<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\ProfessionalRosterShift;
use App\Modules\Administration\Models\ProfessionalShiftAttendanceRecord;
use App\Modules\Administration\Models\ProfessionalShiftSwapRequest;

class ProfessionalRosterDashboardService
{
    public function metrics(): array
    {
        $unit = session('current_unit_id');
        $shifts = ProfessionalRosterShift::query()->when($unit, fn ($q) => $q->where('unit_id', $unit))->whereDate('shift_date', today());

        return ['today_shifts' => (clone $shifts)->count(), 'on_duty_professionals' => (clone $shifts)->active()->distinct('professional_id')->count('professional_id'), 'medical_coverage' => (clone $shifts)->whereHas('professional', fn ($q) => $q->where('professional_type', 'physician'))->active()->count(), 'nursing_coverage' => (clone $shifts)->whereHas('professional', fn ($q) => $q->whereIn('professional_type', ['nurse', 'nursing_technician']))->active()->count(), 'pending_swaps' => ProfessionalShiftSwapRequest::query()->when($unit, fn ($q) => $q->where('unit_id', $unit))->where('status', 'requested')->count(), 'recent_absences' => ProfessionalShiftAttendanceRecord::query()->when($unit, fn ($q) => $q->where('unit_id', $unit))->whereIn('status', ['absent', 'justified_absence'])->where('created_at', '>=', now()->subDays(7))->count(), 'recent_delays' => ProfessionalShiftAttendanceRecord::query()->when($unit, fn ($q) => $q->where('unit_id', $unit))->where('delay_minutes', '>', 0)->where('created_at', '>=', now()->subDays(7))->count(), 'uncovered_shifts' => (clone $shifts)->where('required', true)->whereNull('professional_id')->count()];
    }

    public function coverage(int $unitId, string $date): array
    {
        return ProfessionalRosterShift::query()->where('unit_id', $unitId)->whereDate('shift_date', $date)->active()->with(['professional', 'sector', 'room'])->get()->groupBy(fn ($s) => $s->sector?->name ?? 'Cobertura geral')->map->values()->all();
    }
}
