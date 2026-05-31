<?php

namespace App\Modules\Scheduling\Services;

use App\Models\User;
use App\Modules\Administration\Models\HealthcareProfessional;
use App\Modules\Administration\Services\ProfessionalAvailabilityService;
use App\Modules\Administration\Services\ProfessionalRosterConflictService;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisScheduleBlock;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class SchedulingAvailabilityService
{
    public function __construct(
        private readonly ProfessionalAvailabilityService $professionals,
        private readonly ProfessionalRosterConflictService $rosterConflicts,
    ) {}

    public function professionalAvailable(?int $professionalId, int $unitId): bool
    {
        if (! $professionalId) {
            return true;
        }

        $professional = HealthcareProfessional::query()->find($professionalId);

        if ($professional) {
            return $this->professionals->isAvailable($professional, $unitId);
        }

        return $this->professionalUserAvailable($professionalId, $unitId);
    }

    public function professionalUserAvailable(?int $userId, int $unitId): bool
    {
        if (! $userId) {
            return true;
        }

        $user = User::query()->find($userId);
        $professional = $user?->healthcareProfessional;

        if ($professional) {
            return $this->professionals->isAvailable($professional, $unitId);
        }

        return (bool) ($user?->active ?? $user?->is_active ?? false);
    }

    public function professionalOverlap(?int $professionalId, int $unitId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreAppointmentId = null, ?int $ignoreShiftId = null): bool
    {
        if (! $professionalId) {
            return false;
        }

        $userId = HealthcareProfessional::query()->find($professionalId)?->user_id ?: $professionalId;
        $appointment = MedicalAppointment::query()
            ->where('unit_id', $unitId)
            ->where(fn ($query) => $query->where('professional_id', $professionalId)->orWhere('professional_user_id', $userId))
            ->whereNotIn('status', [MedicalAppointmentStatus::Cancelled->value, MedicalAppointmentStatus::NoShow->value, MedicalAppointmentStatus::Rescheduled->value])
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->where('scheduled_at', '<', $endsAt)
            ->where('scheduled_end_at', '>', $startsAt)
            ->exists();

        $profile = HealthcareProfessional::query()->find($professionalId) ?: User::query()->find($professionalId)?->healthcareProfessional;
        $shift = $profile && $this->rosterConflicts->hasPublishedShift($profile->id, $startsAt, $endsAt);

        return $appointment || $shift;
    }

    public function professionalUserOverlap(?int $userId, int $unitId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreAppointmentId = null, ?int $ignoreShiftId = null): bool
    {
        if (! $userId) {
            return false;
        }

        $profile = User::query()->find($userId)?->healthcareProfessional;

        $appointment = MedicalAppointment::query()
            ->where('unit_id', $unitId)
            ->where('professional_user_id', $userId)
            ->whereNotIn('status', [MedicalAppointmentStatus::Cancelled->value, MedicalAppointmentStatus::NoShow->value, MedicalAppointmentStatus::Rescheduled->value])
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->where('scheduled_at', '<', $endsAt)
            ->where('scheduled_end_at', '>', $startsAt)
            ->exists();

        $shift = $profile && $this->rosterConflicts->hasPublishedShift($profile->id, $startsAt, $endsAt);

        return $appointment || $shift;
    }

    public function patientOverlap(?int $patientId, int $unitId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreAppointmentId = null, ?int $ignoreOccurrenceId = null): bool
    {
        if (! $patientId) {
            return false;
        }

        $appointment = MedicalAppointment::query()
            ->where('unit_id', $unitId)
            ->where('patient_id', $patientId)
            ->whereNotIn('status', [MedicalAppointmentStatus::Cancelled->value, MedicalAppointmentStatus::NoShow->value, MedicalAppointmentStatus::Rescheduled->value])
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->where('scheduled_at', '<', $endsAt)
            ->where('scheduled_end_at', '>', $startsAt)
            ->exists();

        $occurrence = HemodialysisScheduleOccurrence::query()
            ->where('unit_id', $unitId)
            ->where('patient_id', $patientId)
            ->when($ignoreOccurrenceId, fn ($query) => $query->whereKeyNot($ignoreOccurrenceId))
            ->whereNotIn('status', [HemodialysisOccurrenceStatus::Cancelled->value, HemodialysisOccurrenceStatus::Missed->value])
            ->whereDate('occurrence_date', $startsAt->toDateString())
            ->exists();

        return $appointment || $occurrence;
    }

    public function stationAvailable(?int $stationId): bool
    {
        if (! $stationId) {
            return true;
        }

        $station = DialysisStation::query()->find($stationId);

        return $station && $station->active && $station->available && $station->status === DialysisStationStatus::Available->value;
    }

    public function machineAvailable(?int $machineId): bool
    {
        if (! $machineId) {
            return true;
        }

        $machine = DialysisMachine::query()->find($machineId);

        return $machine && $machine->active && $machine->available && ! $machine->blocked && $machine->status === DialysisMachineStatus::Available->value;
    }

    public function resourceOverlap(string $resource, ?int $id, int $unitId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreOccurrenceId = null): bool
    {
        if (! $id) {
            return false;
        }

        return HemodialysisScheduleOccurrence::query()
            ->where('unit_id', $unitId)
            ->where($resource.'_id', $id)
            ->when($ignoreOccurrenceId, fn ($query) => $query->whereKeyNot($ignoreOccurrenceId))
            ->whereNotIn('status', [HemodialysisOccurrenceStatus::Cancelled->value, HemodialysisOccurrenceStatus::Missed->value])
            ->whereDate('occurrence_date', $startsAt->toDateString())
            ->exists();
    }

    public function hasScheduleBlock(array $context): bool
    {
        if (! Schema::hasTable('hemodialysis_schedule_blocks')) {
            return false;
        }

        $startsAt = Carbon::parse($context['starts_at']);
        $endsAt = Carbon::parse($context['ends_at'] ?? $startsAt->copy()->addMinutes(30));

        return HemodialysisScheduleBlock::query()
            ->where('unit_id', $context['unit_id'])
            ->where('active', true)
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->where(function ($query) use ($context): void {
                $query->whereNull('room_id')->orWhere('room_id', $context['room_id'] ?? 0)
                    ->orWhere('station_id', $context['station_id'] ?? 0)
                    ->orWhere('machine_id', $context['machine_id'] ?? 0);
            })
            ->exists();
    }

    public function hasCurrentPrescription(?int $patientId): bool
    {
        return ! $patientId || DialysisPrescription::query()->where('patient_id', $patientId)->current()->active()->where(function ($query): void {
            $query->whereNull('valid_until')->orWhereDate('valid_until', '>=', today());
        })->exists();
    }

    public function hasVascularAccess(array $context): bool
    {
        if (! empty($context['vascular_access_id'])) {
            return true;
        }

        return ! empty($context['dialysis_prescription_id'])
            && (bool) DialysisPrescription::query()->whereKey($context['dialysis_prescription_id'])->whereNotNull('vascular_access_id')->exists();
    }
}
