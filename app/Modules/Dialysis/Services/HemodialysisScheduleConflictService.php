<?php

namespace App\Modules\Dialysis\Services;

use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Scheduling\Enums\SchedulingContextType;
use App\Modules\Scheduling\Services\SchedulingEngineService;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class HemodialysisScheduleConflictService
{
    public function __construct(private readonly SchedulingEngineService $schedulingEngine) {}

    public function assertAvailable(array $data, ?int $ignore = null): void
    {
        $date = Carbon::parse($data['occurrence_date'])->toDateString();
        $q = HemodialysisScheduleOccurrence::query()->forUnit((int) $data['unit_id'])->whereDate('occurrence_date', $date)->where('shift_id', $data['shift_id'])->where('id', '!=', $ignore ?? 0)->whereNotIn('status', [HemodialysisOccurrenceStatus::Cancelled->value, HemodialysisOccurrenceStatus::Missed->value]);
        if ((clone $q)->where('station_id', $data['station_id'])->exists()) {
            throw ValidationException::withMessages(['station_id' => 'A cadeira já está ocupada neste turno e data.']);
        }
        if (! empty($data['machine_id']) && (clone $q)->where('machine_id', $data['machine_id'])->exists()) {
            throw ValidationException::withMessages(['machine_id' => 'A máquina já está alocada neste turno e data.']);
        }
        if ((clone $q)->where('patient_id', $data['patient_id'])->exists()) {
            throw ValidationException::withMessages(['patient_id' => 'O paciente já possui sessão neste turno e data.']);
        }
        $when = Carbon::parse($date.' '.($data['starts_at'] ?? '00:00'));
        $end = Carbon::parse($date.' '.($data['ends_at'] ?? '23:59'));
        $blocked = HemodialysisScheduleBlock::query()->forUnit((int) $data['unit_id'])->where('active', true)->where('starts_at', '<', $end)->where('ends_at', '>', $when)->where(fn ($b) => $b->whereNull('shift_id')->orWhere('shift_id', $data['shift_id']))->where(fn ($b) => $b->where('room_id', $data['room_id'])->orWhere('station_id', $data['station_id'])->when(! empty($data['machine_id']), fn ($b) => $b->orWhere('machine_id', $data['machine_id'])))->exists();
        if ($blocked) {
            throw ValidationException::withMessages(['station_id' => 'Existe bloqueio operacional para esta alocação.']);
        }
        $this->schedulingEngine->assertAllows(SchedulingContextType::HemodialysisSchedule->value, ['unit_id' => (int) $data['unit_id'], 'patient_id' => $data['patient_id'] ?? null, 'room_id' => $data['room_id'] ?? null, 'station_id' => $data['station_id'] ?? null, 'machine_id' => $data['machine_id'] ?? null, 'dialysis_prescription_id' => $data['dialysis_prescription_id'] ?? null, 'vascular_access_id' => $data['vascular_access_id'] ?? null, 'starts_at' => $when, 'ends_at' => $end, 'ignore_occurrence_id' => $ignore], auth()->user());
    }

    public function conflicts(string $date): array
    {
        return [];
    }
}
