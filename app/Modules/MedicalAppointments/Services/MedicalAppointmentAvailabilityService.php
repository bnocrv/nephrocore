<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Models\User;
use App\Modules\Administration\Services\ProfessionalAvailabilityService;
use App\Modules\Administration\Services\ProfessionalRosterConflictService;
use App\Modules\MedicalAppointments\Enums\MedicalAppointmentStatus;
use App\Modules\MedicalAppointments\Models\MedicalAppointment;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentBlock;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentSchedule;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MedicalAppointmentAvailabilityService
{
    public function __construct(private readonly ProfessionalAvailabilityService $professionals, private readonly ProfessionalRosterConflictService $rosterConflicts) {}

    public function availableSlots(int $unitId, int $professionalId, string|Carbon $date): Collection
    {
        $day = Carbon::parse($date)->startOfDay();
        $weekday = $day->dayOfWeekIso;
        $schedule = MedicalAppointmentSchedule::query()
            ->active()
            ->where('unit_id', $unitId)
            ->where('professional_user_id', $professionalId)
            ->whereJsonContains('weekdays', $weekday)
            ->first();

        if (! $schedule) {
            return collect();
        }

        $start = Carbon::parse($day->toDateString().' '.$schedule->start_time);
        $end = Carbon::parse($day->toDateString().' '.$schedule->end_time);
        $duration = (int) $schedule->appointment_duration_minutes;
        $slots = collect();

        while ($start->copy()->addMinutes($duration)->lte($end)) {
            $slotEnd = $start->copy()->addMinutes($duration);
            $busy = $this->hasConflict($unitId, $professionalId, $start, $slotEnd);
            $blocked = $this->hasBlock($unitId, $professionalId, $start, $slotEnd);
            $slots->push(['starts_at' => $start->copy(), 'ends_at' => $slotEnd, 'available' => ! $busy && ! $blocked, 'blocked' => $blocked, 'busy' => $busy]);
            $start = $slotEnd;
        }

        return $slots;
    }

    public function withinActiveSchedule(int $unitId, int $professionalId, Carbon $startsAt, Carbon $endsAt): bool
    {
        $profile = User::query()->find($professionalId)?->healthcareProfessional;
        if ($profile && ! $this->professionals->isAvailable($profile, $unitId)) {
            return false;
        }
        $weekday = $startsAt->dayOfWeekIso;
        $schedule = MedicalAppointmentSchedule::query()
            ->active()
            ->where('unit_id', $unitId)
            ->where('professional_user_id', $professionalId)
            ->whereJsonContains('weekdays', $weekday)
            ->first();

        if (! $schedule) {
            return false;
        }

        $dayStart = Carbon::parse($startsAt->toDateString().' '.$schedule->start_time);
        $dayEnd = Carbon::parse($startsAt->toDateString().' '.$schedule->end_time);

        return $startsAt->gte($dayStart) && $endsAt->lte($dayEnd);
    }

    public function hasConflict(int $unitId, int $professionalId, Carbon $startsAt, Carbon $endsAt, ?int $ignoreAppointmentId = null): bool
    {
        $appointmentConflict = MedicalAppointment::query()
            ->where('unit_id', $unitId)
            ->where('professional_user_id', $professionalId)
            ->whereNotIn('status', [MedicalAppointmentStatus::Cancelled->value, MedicalAppointmentStatus::NoShow->value, MedicalAppointmentStatus::Rescheduled->value])
            ->when($ignoreAppointmentId, fn ($query) => $query->whereKeyNot($ignoreAppointmentId))
            ->where('scheduled_at', '<', $endsAt)
            ->where('scheduled_end_at', '>', $startsAt)
            ->exists();
        $profile = User::query()->find($professionalId)?->healthcareProfessional;

        return $appointmentConflict || ($profile && $this->rosterConflicts->hasPublishedShift($profile->id, $startsAt, $endsAt));
    }

    public function hasBlock(int $unitId, int $professionalId, Carbon $startsAt, Carbon $endsAt): bool
    {
        return MedicalAppointmentBlock::query()
            ->active()
            ->where('unit_id', $unitId)
            ->where(fn ($query) => $query->whereNull('professional_user_id')->orWhere('professional_user_id', $professionalId))
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->exists();
    }
}
