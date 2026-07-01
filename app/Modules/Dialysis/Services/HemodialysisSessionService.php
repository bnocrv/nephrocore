<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\HemodialysisSessionStatus;
use App\Modules\Dialysis\Enums\HemodialysisSessionType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisStation;
use App\Modules\Dialysis\Models\HemodialysisSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HemodialysisSessionService
{
    public function __construct(private readonly AuditLogger $audit, private readonly PatientTimelineService $timeline, private readonly NotificationService $notifications, private readonly HemodialysisSessionValidationService $validation) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): HemodialysisSession
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): HemodialysisSession {
            $this->validation->patient($patient);
            $record = $this->openMedicalRecordFor($patient);
            $data = $this->normalizeStructure($data);
            $session = HemodialysisSession::query()->create($data + [
                'unit_id' => $patient->unit_id,
                'patient_id' => $patient->id,
                'medical_record_id' => $record->id,
                'session_number' => $data['session_number'] ?? $this->nextNumber($patient),
                'status' => $data['status'] ?? HemodialysisSessionStatus::Scheduled->value,
                'session_type' => $data['session_type'] ?? HemodialysisSessionType::Routine->value,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->audit('hemodialysis_session.created', $session, [], $request);
            $this->timelineEvent($session, 'Sessão HD agendada', 'info', $actor, $request);

            return $session->refresh();
        });
    }

    public function update(HemodialysisSession $session, array $data, User $actor, ?Request $request = null): HemodialysisSession
    {
        if (in_array($session->status, [HemodialysisSessionStatus::Completed->value, HemodialysisSessionStatus::Cancelled->value], true)) {
            throw ValidationException::withMessages(['status' => 'Sessão encerrada ou cancelada não pode ser editada.']);
        }
        $old = $session->only(array_keys($data));
        $data = $this->normalizeStructure($data);
        $session->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit('hemodialysis_session.updated', $session, $old, $request);

        return $session->refresh();
    }

    public function cancel(HemodialysisSession $session, string $reason, User $actor, ?Request $request = null): HemodialysisSession
    {
        if ($session->status === HemodialysisSessionStatus::InProgress->value) {
            app(HemodialysisSessionEndService::class)->releaseResources($session, $actor, $request);
        }
        $session->forceFill(['status' => HemodialysisSessionStatus::Cancelled->value, 'cancelled_at' => now(), 'cancellation_reason' => $reason, 'updated_by' => $actor->id])->save();
        $this->audit('hemodialysis_session.cancelled', $session, [], $request);
        $this->timelineEvent($session, 'Sessão HD cancelada', 'warning', $actor, $request);
        $this->notifications->notifyPermission('hemodialysis_sessions.view', ['title' => 'Sessão HD cancelada', 'message' => $session->patient->display_name.' - '.$reason, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $session->unit_id, 'metadata' => $this->meta($session)]);

        return $session->refresh();
    }

    public function openMedicalRecordFor(Patient $patient): ElectronicMedicalRecord
    {
        $record = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();
        if ($record && ! $record->isOpen()) {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário fechado não aceita sessão HD.']);
        }

        return $record ?: ElectronicMedicalRecord::query()->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'record_number' => $patient->medical_record_number ?: $patient->registration_number, 'status' => 'open', 'opened_at' => now(), 'created_by' => auth()->id(), 'updated_by' => auth()->id()]);
    }

    public function normalizeStructure(array $data): array
    {
        if (! empty($data['station_id'])) {
            $station = DialysisStation::query()->where('unit_id', session('current_unit_id'))->findOrFail($data['station_id']);
            $data['room_id'] = $station->room_id;
            $data['sector_id'] = $station->sector_id ?: $station->room?->sector_id;
        }
        if (! empty($data['machine_id'])) {
            $machine = DialysisMachine::query()->where('unit_id', session('current_unit_id'))->findOrFail($data['machine_id']);
            $data['room_id'] ??= $machine->room_id;
            $data['station_id'] ??= $machine->station_id;
            $data['sector_id'] ??= $machine->sector_id;
        }

        return $data;
    }

    public function audit(string $event, HemodialysisSession $session, array $old = [], ?Request $request = null): void
    {
        $this->audit->log(['event' => $event, 'auditable' => $session, 'old_values' => $old, 'new_values' => $session->only(['status', 'started_at', 'ended_at', 'has_incident', 'requires_medical_review']), 'metadata' => $this->meta($session), 'request' => $request]);
    }

    public function timelineEvent(HemodialysisSession $session, string $title, string $severity, User $actor, ?Request $request = null): void
    {
        $this->timeline->automatic($session->patient, ['event_type' => 'dialysis_preparation', 'category' => 'medical_record', 'title' => $title, 'summary' => "{$session->session_number} · {$session->display_shift}", 'severity' => $severity, 'visibility' => 'restricted', 'is_important' => $severity !== 'info', 'metadata' => $this->meta($session)], $actor, $session, $request);
    }

    public function meta(HemodialysisSession $session): array
    {
        return ['session_id' => $session->id, 'patient_id' => $session->patient_id, 'unit_id' => $session->unit_id, 'station_id' => $session->station_id, 'machine_id' => $session->machine_id, 'status' => $session->status];
    }

    private function nextNumber(Patient $patient): string
    {
        return 'HD-'.now()->format('Ymd').'-'.str_pad((string) (HemodialysisSession::query()->where('patient_id', $patient->id)->withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
