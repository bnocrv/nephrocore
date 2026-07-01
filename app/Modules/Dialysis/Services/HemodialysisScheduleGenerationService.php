<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceType;
use App\Modules\Dialysis\Enums\HemodialysisScheduleSlotType;
use App\Modules\Dialysis\Enums\HemodialysisScheduleStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use App\Modules\Dialysis\Models\HemodialysisScheduleSlot;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisScheduleGenerationService
{
    public function __construct(private readonly HemodialysisScheduleOccurrenceService $occurrences, private readonly HemodialysisSessionService $sessions, private readonly SessionPrescriptionApplicationService $prescriptions, private readonly AuditLogger $audit) {}

    public function generate(string $from, string $until, User $actor, ?Request $request = null): int
    {
        $count = 0;
        foreach (HemodialysisScheduleSlot::query()->with('template')->forCurrentUnit()->whereNotNull('patient_id')->where('status', '!=', 'cancelled')->get() as $slot) {
            foreach (CarbonPeriod::create($from, $until) as $date) {
                if ($slot->slot_date && ! $slot->slot_date->isSameDay($date)) {
                    continue;
                }if (! $slot->slot_date && $slot->weekday !== $date->dayOfWeekIso) {
                    continue;
                }if ($slot->template && ($slot->template->status !== HemodialysisScheduleStatus::Active->value || $date->lt($slot->template->valid_from) || ($slot->template->valid_until && $date->gt($slot->template->valid_until)))) {
                    continue;
                }if (HemodialysisScheduleOccurrence::query()->where('schedule_slot_id', $slot->id)->whereDate('occurrence_date', $date)->exists()) {
                    continue;
                }$this->occurrences->create(['unit_id' => $slot->unit_id, 'schedule_slot_id' => $slot->id, 'template_id' => $slot->template_id, 'patient_id' => $slot->patient_id, 'dialysis_prescription_id' => $slot->template?->dialysis_prescription_id, 'vascular_access_id' => $slot->template?->vascular_access_id, 'occurrence_date' => $date->toDateString(), 'shift_id' => $slot->shift_id, 'room_id' => $slot->room_id, 'station_id' => $slot->station_id, 'machine_id' => $slot->machine_id, 'starts_at' => $slot->starts_at, 'ends_at' => $slot->ends_at, 'occurrence_type' => $this->type($slot->slot_type)], $actor, $request);
                $count++;
            }
        }$this->audit->info('hemodialysis_schedule.generated', null, ['unit_id' => (int) session('current_unit_id'), 'from' => $from, 'until' => $until, 'occurrences' => $count], $request);

        return $count;
    }

    public function session(HemodialysisScheduleOccurrence $o, User $actor, ?Request $request = null): HemodialysisSession
    {
        return DB::transaction(function () use ($o, $actor, $request) {
            if ($o->hemodialysis_session_id) {
                return $o->session;
            }if ($o->status !== HemodialysisOccurrenceStatus::Confirmed->value) {
                throw ValidationException::withMessages(['status' => 'Confirme a ocorrência antes de gerar a sessão.']);
            }$shift = $o->shift;
            $session = $this->sessions->create($o->patient, ['hemodialysis_schedule_occurrence_id' => $o->id, 'hemodialysis_shift_id' => $shift->id, 'vascular_access_id' => $o->vascular_access_id, 'room_id' => $o->room_id, 'station_id' => $o->station_id, 'machine_id' => $o->machine_id, 'session_date' => $o->occurrence_date, 'shift' => $shift->code, 'session_type' => $this->sessionType($o->occurrence_type), 'scheduled_start_at' => Carbon::parse($o->occurrence_date->toDateString().' '.$shift->starts_at), 'scheduled_end_at' => Carbon::parse($o->occurrence_date->toDateString().' '.$shift->ends_at)], $actor, $request);
            $o->forceFill(['hemodialysis_session_id' => $session->id, 'status' => HemodialysisOccurrenceStatus::GeneratedSession->value, 'generated_at' => now(), 'updated_by' => $actor->id])->save();
            if ($o->dialysis_prescription_id) {
                $this->prescriptions->apply($session, $o->prescription, $actor, $request);
            }$this->audit->info('hemodialysis_schedule.session_generated', $o, ['occurrence_id' => $o->id, 'session_id' => $session->id, 'patient_id' => $o->patient_id, 'unit_id' => $o->unit_id], $request);

            return $session;
        });
    }

    private function type(string $type): string
    {
        return match ($type) {
            HemodialysisScheduleSlotType::Extra->value => HemodialysisOccurrenceType::Extra->value,HemodialysisScheduleSlotType::Urgent->value => HemodialysisOccurrenceType::Urgent->value,HemodialysisScheduleSlotType::Inpatient->value => HemodialysisOccurrenceType::Inpatient->value,default => HemodialysisOccurrenceType::Regular->value
        };
    }

    private function sessionType(string $type): string
    {
        return match ($type) {
            HemodialysisOccurrenceType::Extra->value => HemodialysisSessionType::Extra->value,HemodialysisOccurrenceType::Urgent->value => HemodialysisSessionType::Emergency->value,HemodialysisOccurrenceType::Inpatient->value => HemodialysisSessionType::Inpatient->value,default => HemodialysisSessionType::Routine->value
        };
    }
}
