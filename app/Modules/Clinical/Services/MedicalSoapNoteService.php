<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Compliance\Services\DigitalSignatureService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MedicalSoapNoteService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PatientTimelineService $timeline,
        private readonly MedicalSoapNoteSummaryService $summary,
    ) {}

    public function createDraft(Patient $patient, array $data, User $actor, ?Request $request = null): MedicalSoapNote
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): MedicalSoapNote {
            $record = $this->openMedicalRecordFor($patient);

            $note = MedicalSoapNote::query()->create($this->payload($patient, $record, $data, $actor));

            $this->audit('soap_notes.draft_created', $note, [], $this->safe($note), $request);
            $this->timeline->automatic($patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Evolução SOAP criada',
                'summary' => $this->summary->timelineSummary($note),
                'severity' => $this->summary->alertTone($note),
                'visibility' => $this->visibilityFor($note),
                'is_important' => $note->is_important,
                'metadata' => $this->meta($note),
            ], $actor, $note, $request);

            return $note->refresh();
        });
    }

    public function update(MedicalSoapNote $note, array $data, User $actor, ?Request $request = null): MedicalSoapNote
    {
        app(DigitalSignatureService::class)->ensureNotSigned($note);

        if (! $note->can_be_edited) {
            $this->auditLogger->blocked('soap_notes.update_blocked', $note, $this->meta($note), $request);
            throw ValidationException::withMessages(['status' => 'Evolução finalizada não pode ser editada diretamente. Use correção.']);
        }

        return DB::transaction(function () use ($note, $data, $actor, $request): MedicalSoapNote {
            $old = $note->only(array_keys($data));
            $note->fill($data + ['updated_by' => $actor->id])->save();

            $this->audit('soap_notes.updated', $note, $old, $this->safe($note), $request);

            return $note->refresh();
        });
    }

    public function cancel(MedicalSoapNote $note, string $reason, User $actor, ?Request $request = null): MedicalSoapNote
    {
        app(DigitalSignatureService::class)->ensureNotSigned($note);

        return DB::transaction(function () use ($note, $reason, $actor, $request): MedicalSoapNote {
            $note->forceFill([
                'status' => SoapNoteStatus::Cancelled->value,
                'correction_reason' => $reason,
                'updated_by' => $actor->id,
            ])->save();

            $this->audit('soap_notes.cancelled', $note, [], $this->safe($note), $request);
            $this->timeline->automatic($note->patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Evolução SOAP cancelada',
                'summary' => Str::limit($reason, 180),
                'severity' => 'warning',
                'visibility' => $this->visibilityFor($note),
                'is_important' => true,
                'metadata' => $this->meta($note),
            ], $actor, $note, $request);

            return $note->refresh();
        });
    }

    public function openMedicalRecordFor(Patient $patient): ElectronicMedicalRecord
    {
        $latest = ElectronicMedicalRecord::query()
            ->where('patient_id', $patient->id)
            ->where('unit_id', $patient->unit_id)
            ->latest('id')
            ->first();

        if ($latest && $latest->status !== 'open') {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário bloqueado ou fechado não aceita nova evolução.']);
        }

        if ($latest) {
            return $latest;
        }

        return ElectronicMedicalRecord::query()->create([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'record_number' => $patient->medical_record_number ?: $patient->registration_number,
            'status' => 'open',
            'opened_at' => now(),
        ]);
    }

    public function visibilityFor(MedicalSoapNote $note): string
    {
        return match ($note->confidentiality_level) {
            SoapNoteConfidentiality::Confidential->value => 'confidential',
            SoapNoteConfidentiality::Restricted->value => 'restricted',
            default => 'restricted',
        };
    }

    public function audit(string $event, MedicalSoapNote $note, array $old = [], array $new = [], ?Request $request = null): void
    {
        $this->auditLogger->log([
            'event' => $event,
            'auditable' => $note,
            'old_values' => $old,
            'new_values' => $new,
            'metadata' => $this->meta($note),
            'request' => $request,
        ]);
    }

    public function meta(MedicalSoapNote $note): array
    {
        return [
            'patient_id' => $note->patient_id,
            'medical_record_id' => $note->medical_record_id,
            'soap_note_id' => $note->id,
            'medical_record_entry_id' => $note->medical_record_entry_id,
            'unit_id' => $note->unit_id,
            'status' => $note->status,
            'confidentiality_level' => $note->confidentiality_level,
        ];
    }

    public function safe(MedicalSoapNote $note): array
    {
        return $note->only(['title', 'status', 'confidentiality_level', 'is_important', 'requires_follow_up', 'follow_up_at', 'has_critical_alert']);
    }

    private function payload(Patient $patient, ElectronicMedicalRecord $record, array $data, User $actor): array
    {
        $data['unit_id'] = $patient->unit_id;
        $data['patient_id'] = $patient->id;
        $data['medical_record_id'] = $record->id;
        $data['status'] = SoapNoteStatus::Draft->value;
        $data['confidentiality_level'] ??= SoapNoteConfidentiality::Normal->value;
        $data['note_number'] ??= $this->nextNoteNumber($patient);
        $data['created_by'] = $actor->id;
        $data['updated_by'] = $actor->id;
        $data['is_important'] = (bool) ($data['is_important'] ?? false);
        $data['requires_follow_up'] = (bool) ($data['requires_follow_up'] ?? false);
        $data['has_critical_alert'] = (bool) ($data['has_critical_alert'] ?? false);

        return $data;
    }

    private function nextNoteNumber(Patient $patient): string
    {
        $next = MedicalSoapNote::query()->where('patient_id', $patient->id)->withTrashed()->count() + 1;

        return 'SOAP-'.now()->format('Ymd').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
