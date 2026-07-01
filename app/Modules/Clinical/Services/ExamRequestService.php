<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\ExamRequestPriority;
use App\Modules\Clinical\Enums\ExamRequestStatus;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\ExamRequest;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamRequestService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): ExamRequest
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): ExamRequest {
            $record = $this->openMedicalRecordFor($patient);
            $examRequest = ExamRequest::query()->create($data + [
                'unit_id' => $patient->unit_id,
                'patient_id' => $patient->id,
                'medical_record_id' => $record->id,
                'request_number' => $data['request_number'] ?? $this->nextNumber($patient),
                'status' => ExamRequestStatus::Draft->value,
                'priority' => $data['priority'] ?? ExamRequestPriority::Routine->value,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);
            $this->audit('exam_requests.created', $examRequest, [], $request);
            $this->timelineEvent($examRequest, 'Solicitação de exames criada', 'info', $actor, $request);

            return $examRequest->refresh();
        });
    }

    public function update(ExamRequest $examRequest, array $data, User $actor, ?Request $request = null): ExamRequest
    {
        if ($examRequest->status === ExamRequestStatus::Cancelled->value) {
            throw ValidationException::withMessages(['status' => 'Solicitação cancelada não pode ser alterada.']);
        }
        $old = $examRequest->only(array_keys($data));
        $examRequest->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit('exam_requests.updated', $examRequest, $old, $request);

        return $examRequest->refresh();
    }

    public function submit(ExamRequest $examRequest, User $actor, ?Request $request = null): ExamRequest
    {
        if (! $examRequest->items()->exists()) {
            throw ValidationException::withMessages(['items' => 'Inclua ao menos um exame antes de enviar a solicitação.']);
        }
        if ($examRequest->status === ExamRequestStatus::Cancelled->value) {
            throw ValidationException::withMessages(['status' => 'Solicitação cancelada não pode ser enviada.']);
        }

        return DB::transaction(function () use ($examRequest, $actor, $request): ExamRequest {
            $examRequest->forceFill(['status' => ExamRequestStatus::Requested->value, 'requested_at' => now(), 'requested_by' => $actor->id, 'updated_by' => $actor->id])->save();
            $this->createMedicalRecordEntry($examRequest, $actor, false);
            $this->audit('exam_requests.submitted', $examRequest, [], $request);
            $this->timelineEvent($examRequest, 'Solicitação de exames enviada', $examRequest->priority === ExamRequestPriority::Emergency->value ? 'critical' : 'info', $actor, $request);
            if (in_array($examRequest->priority, [ExamRequestPriority::Urgent->value, ExamRequestPriority::Emergency->value], true)) {
                $this->notifications->notifyPermission('exam_requests.view', ['title' => 'Exame urgente solicitado', 'message' => $examRequest->patient->display_name.' - '.$examRequest->request_number, 'category' => 'clinical', 'severity' => $examRequest->priority === 'emergency' ? 'critical' : 'warning', 'unit_id' => $examRequest->unit_id, 'metadata' => $this->meta($examRequest), 'action_url' => route('clinical.patients.medical-record.exams.show', [$examRequest->patient_id, $examRequest])]);
            }

            return $examRequest->refresh();
        });
    }

    public function cancel(ExamRequest $examRequest, string $reason, User $actor, ?Request $request = null): ExamRequest
    {
        $examRequest->forceFill(['status' => ExamRequestStatus::Cancelled->value, 'cancelled_at' => now(), 'cancelled_by' => $actor->id, 'notes' => trim(($examRequest->notes ?: '')."\nCancelamento: {$reason}"), 'updated_by' => $actor->id])->save();
        $examRequest->items()->where('status', '!=', 'reviewed')->update(['status' => 'cancelled', 'updated_by' => $actor->id]);
        $this->audit('exam_requests.cancelled', $examRequest, [], $request);
        $this->timelineEvent($examRequest, 'Solicitação de exames cancelada', 'warning', $actor, $request);
        $this->notifications->notifyPermission('exam_requests.view', ['title' => 'Pedido de exame cancelado', 'message' => $examRequest->patient->display_name.' - '.$examRequest->request_number, 'category' => 'clinical', 'severity' => 'warning', 'unit_id' => $examRequest->unit_id, 'metadata' => $this->meta($examRequest)]);

        return $examRequest->refresh();
    }

    public function openMedicalRecordFor(Patient $patient): ElectronicMedicalRecord
    {
        $latest = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();
        if ($latest && ! $latest->isOpen()) {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário bloqueado ou fechado não aceita nova solicitação de exames.']);
        }

        return $latest ?: ElectronicMedicalRecord::query()->create(['unit_id' => $patient->unit_id, 'patient_id' => $patient->id, 'record_number' => $patient->medical_record_number ?: $patient->registration_number, 'status' => 'open', 'opened_at' => now()]);
    }

    public function createMedicalRecordEntry(ExamRequest $examRequest, User $actor, bool $critical): MedicalRecordEntry
    {
        $examRequest->loadMissing('items');

        return MedicalRecordEntry::query()->create([
            'unit_id' => $examRequest->unit_id,
            'patient_id' => $examRequest->patient_id,
            'medical_record_id' => $examRequest->medical_record_id,
            'episode_id' => $examRequest->episode_id,
            'category' => 'medical',
            'entry_type' => $critical ? 'clinical_note' : 'preparation',
            'title' => $critical ? 'Resultado crítico de exame' : 'Solicitação de exames',
            'content' => $examRequest->request_number.' - '.$examRequest->items->pluck('exam_name')->join(', '),
            'status' => 'final',
            'is_signed' => false,
            'recorded_at' => now(),
            'metadata' => $this->meta($examRequest) + ['critical' => $critical],
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);
    }

    public function audit(string $event, ExamRequest $examRequest, array $old = [], ?Request $request = null): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $examRequest, 'old_values' => $old, 'new_values' => $examRequest->only(['status', 'priority', 'requested_at', 'resulted_at']), 'metadata' => $this->meta($examRequest), 'request' => $request]);
    }

    public function timelineEvent(ExamRequest $examRequest, string $title, string $severity, User $actor, ?Request $request = null): void
    {
        $this->timeline->automatic($examRequest->patient, ['event_type' => 'exam_request', 'category' => 'medical_record', 'title' => $title, 'summary' => $examRequest->request_number, 'severity' => $severity, 'visibility' => 'restricted', 'is_important' => $severity !== 'info', 'metadata' => $this->meta($examRequest)], $actor, $examRequest, $request);
    }

    public function meta(ExamRequest $examRequest): array
    {
        return ['patient_id' => $examRequest->patient_id, 'exam_request_id' => $examRequest->id, 'unit_id' => $examRequest->unit_id, 'status' => $examRequest->status, 'critical' => $examRequest->is_critical];
    }

    private function nextNumber(Patient $patient): string
    {
        return 'EX-'.now()->format('Ymd').'-'.str_pad((string) (ExamRequest::query()->where('patient_id', $patient->id)->withTrashed()->count() + 1), 4, '0', STR_PAD_LEFT);
    }
}
