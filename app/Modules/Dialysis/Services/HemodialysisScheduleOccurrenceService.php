<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceStatus;
use App\Modules\Dialysis\Enums\HemodialysisOccurrenceType;
use App\Modules\Dialysis\Models\DialysisPrescription;
use App\Modules\Dialysis\Models\HemodialysisScheduleOccurrence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisScheduleOccurrenceService
{
    public function __construct(private readonly HemodialysisScheduleConflictService $conflicts, private readonly AuditLogger $audit, private readonly PatientTimelineService $timeline, private readonly NotificationService $notifications) {}

    public function create(array $data, User $actor, ?Request $request = null): HemodialysisScheduleOccurrence
    {
        if (($data['occurrence_type'] ?? null) === HemodialysisOccurrenceType::Urgent->value && blank($data['notes'] ?? null)) {
            throw ValidationException::withMessages(['notes' => 'Encaixe urgente exige justificativa.']);
        }$data['dialysis_prescription_id'] ??= DialysisPrescription::query()->where('patient_id', $data['patient_id'])->current()->active()->value('id');
        $this->conflicts->assertAvailable($data);

        return DB::transaction(function () use ($data, $actor, $request) {
            $o = HemodialysisScheduleOccurrence::query()->create($data + ['status' => HemodialysisOccurrenceStatus::Scheduled->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
            $event = $o->occurrence_type === HemodialysisOccurrenceType::Urgent->value ? 'hemodialysis_schedule.urgent_fit_created' : 'hemodialysis_schedule.occurrence_created';
            $this->record($event, $o, $actor, $request, $o->occurrence_type === HemodialysisOccurrenceType::Urgent->value ? 'Encaixe urgente HD criado' : 'Ocorrência HD gerada');
            if ($o->occurrence_type === HemodialysisOccurrenceType::Urgent->value) {
                $this->notify('Encaixe urgente HD', $o, 'warning');
            }

            return $o->refresh();
        });
    }

    public function confirm(HemodialysisScheduleOccurrence $o, User $actor, ?Request $request = null): HemodialysisScheduleOccurrence
    {
        $o->forceFill(['status' => HemodialysisOccurrenceStatus::Confirmed->value, 'confirmed_at' => now(), 'updated_by' => $actor->id])->save();
        $this->record('hemodialysis_schedule.occurrence_confirmed', $o, $actor, $request, 'Ocorrência HD confirmada');

        return $o->refresh();
    }

    public function cancel(HemodialysisScheduleOccurrence $o, string $reason, User $actor, ?Request $request = null): HemodialysisScheduleOccurrence
    {
        if (blank($reason)) {
            throw ValidationException::withMessages(['cancellation_reason' => 'Cancelamento exige motivo.']);
        }$o->forceFill(['status' => HemodialysisOccurrenceStatus::Cancelled->value, 'cancelled_at' => now(), 'cancellation_reason' => $reason, 'updated_by' => $actor->id])->save();
        $this->record('hemodialysis_schedule.occurrence_cancelled', $o, $actor, $request, 'Ocorrência HD cancelada', 'warning');
        $this->notify('Agenda HD cancelada', $o, 'warning');

        return $o->refresh();
    }

    public function reschedule(HemodialysisScheduleOccurrence $o, array $data, User $actor, ?Request $request = null): HemodialysisScheduleOccurrence
    {
        $payload = $data + $o->only(['unit_id', 'patient_id', 'shift_id', 'room_id', 'station_id', 'machine_id']);
        $this->conflicts->assertAvailable($payload, $o->id);
        $o->fill($data + ['updated_by' => $actor->id])->save();
        $this->record('hemodialysis_schedule.occurrence_rescheduled', $o, $actor, $request, 'Ocorrência HD reagendada', 'warning');

        return $o->refresh();
    }

    private function record(string $event, HemodialysisScheduleOccurrence $o, User $actor, ?Request $request, string $title, string $severity = 'info'): void
    {
        $meta = ['patient_id' => $o->patient_id, 'occurrence_id' => $o->id, 'session_id' => $o->hemodialysis_session_id, 'room_id' => $o->room_id, 'station_id' => $o->station_id, 'machine_id' => $o->machine_id, 'shift_id' => $o->shift_id, 'unit_id' => $o->unit_id];
        $this->audit->info($event, $o, $meta, $request);
        $this->timeline->automatic($o->patient, ['event_type' => 'dialysis_preparation', 'category' => 'medical_record', 'title' => $title, 'summary' => $o->occurrence_date->format('d/m/Y').' · '.$o->shift->name, 'severity' => $severity, 'visibility' => 'restricted', 'metadata' => $meta], $actor, $o, $request);
    }

    private function notify(string $title, HemodialysisScheduleOccurrence $o, string $severity): void
    {
        $this->notifications->notifyPermission('hemodialysis_schedule.view', ['title' => $title, 'message' => $o->patient->display_name.' · '.$o->occurrence_date->format('d/m/Y'), 'category' => 'dialysis', 'severity' => $severity, 'unit_id' => $o->unit_id, 'metadata' => ['occurrence_id' => $o->id, 'patient_id' => $o->patient_id]]);
    }
}
