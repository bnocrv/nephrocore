<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\MultidisciplinaryDiscipline;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Clinical\Models\ElectronicMedicalRecord;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MultidisciplinaryNoteService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly PatientTimelineService $timeline,
        private readonly MultidisciplinaryNoteSummaryService $summary,
    ) {}

    public function createDraft(Patient $patient, array $data, User $actor, ?Request $request = null): MultidisciplinaryNote
    {
        $this->validateDisciplinePermission($data['discipline'] ?? null, $actor);

        return DB::transaction(function () use ($patient, $data, $actor, $request): MultidisciplinaryNote {
            $record = $this->openMedicalRecordFor($patient);
            $note = MultidisciplinaryNote::query()->create($this->payload($patient, $record, $data, $actor));
            $this->audit('multidisciplinary_notes.draft_created', $note, [], $this->safe($note), $request);
            $this->timeline->automatic($patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Nota multidisciplinar criada',
                'summary' => $this->summary->timelineSummary($note),
                'severity' => $this->summary->alertTone($note),
                'visibility' => $this->visibilityFor($note),
                'is_important' => $note->is_important,
                'metadata' => $this->meta($note),
            ], $actor, $note, $request);

            return $note->refresh();
        });
    }

    public function update(MultidisciplinaryNote $note, array $data, User $actor, ?Request $request = null): MultidisciplinaryNote
    {
        if (! $note->can_be_edited) {
            $this->auditLogger->blocked('multidisciplinary_notes.update_blocked', $note, $this->meta($note), $request);
            throw ValidationException::withMessages(['status' => 'Nota finalizada não pode ser editada diretamente. Use correção.']);
        }

        $this->validateDisciplinePermission($data['discipline'] ?? $note->discipline, $actor);

        return DB::transaction(function () use ($note, $data, $actor, $request): MultidisciplinaryNote {
            $old = $note->only(array_keys($data));
            $note->fill($data + ['updated_by' => $actor->id])->save();
            $this->audit('multidisciplinary_notes.updated', $note, $old, $this->safe($note), $request);

            return $note->refresh();
        });
    }

    public function cancel(MultidisciplinaryNote $note, string $reason, User $actor, ?Request $request = null): MultidisciplinaryNote
    {
        return DB::transaction(function () use ($note, $reason, $actor, $request): MultidisciplinaryNote {
            $note->forceFill(['status' => MultidisciplinaryNoteStatus::Cancelled->value, 'correction_reason' => $reason, 'updated_by' => $actor->id])->save();
            $this->audit('multidisciplinary_notes.cancelled', $note, [], $this->safe($note), $request);
            $this->timeline->automatic($note->patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Nota multidisciplinar cancelada',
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
        $latest = ElectronicMedicalRecord::query()->where('patient_id', $patient->id)->where('unit_id', $patient->unit_id)->latest('id')->first();

        if ($latest && $latest->status !== 'open') {
            throw ValidationException::withMessages(['medical_record_id' => 'Prontuário bloqueado ou fechado não aceita nova nota multidisciplinar.']);
        }

        return $latest ?: ElectronicMedicalRecord::query()->create([
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'record_number' => $patient->medical_record_number ?: $patient->registration_number,
            'status' => 'open',
            'opened_at' => now(),
        ]);
    }

    public function validateDisciplinePermission(?string $discipline, User $actor): void
    {
        $enum = MultidisciplinaryDiscipline::tryFrom((string) $discipline);
        if (! $enum) {
            throw ValidationException::withMessages(['discipline' => 'Disciplina inválida.']);
        }

        $permission = $enum->permission();
        if ($permission && ! $actor->hasPermission($permission) && ! $actor->isMaster()) {
            throw ValidationException::withMessages(['discipline' => 'Usuário sem permissão para registrar esta disciplina.']);
        }
    }

    public function visibilityFor(MultidisciplinaryNote $note): string
    {
        return match ($note->confidentiality_level) {
            MultidisciplinaryNoteConfidentiality::Confidential->value => 'confidential',
            MultidisciplinaryNoteConfidentiality::Restricted->value => 'restricted',
            default => 'restricted',
        };
    }

    public function audit(string $event, MultidisciplinaryNote $note, array $old = [], array $new = [], ?Request $request = null): void
    {
        $this->auditLogger->log(['event' => $event, 'auditable' => $note, 'old_values' => $old, 'new_values' => $new, 'metadata' => $this->meta($note), 'request' => $request]);
    }

    public function meta(MultidisciplinaryNote $note): array
    {
        return ['patient_id' => $note->patient_id, 'medical_record_id' => $note->medical_record_id, 'multidisciplinary_note_id' => $note->id, 'medical_record_entry_id' => $note->medical_record_entry_id, 'discipline' => $note->discipline, 'unit_id' => $note->unit_id, 'confidentiality_level' => $note->confidentiality_level, 'status' => $note->status];
    }

    public function safe(MultidisciplinaryNote $note): array
    {
        return $note->only(['discipline', 'title', 'status', 'confidentiality_level', 'is_important', 'requires_follow_up', 'follow_up_at']);
    }

    private function payload(Patient $patient, ElectronicMedicalRecord $record, array $data, User $actor): array
    {
        $data['unit_id'] = $patient->unit_id;
        $data['patient_id'] = $patient->id;
        $data['medical_record_id'] = $record->id;
        $data['status'] = MultidisciplinaryNoteStatus::Draft->value;
        $data['confidentiality_level'] ??= MultidisciplinaryNoteConfidentiality::Normal->value;
        $data['note_number'] ??= $this->nextNoteNumber($patient);
        $data['structured_data'] = $data['structured_data'] ?? [];
        $data['is_important'] = (bool) ($data['is_important'] ?? false);
        $data['requires_follow_up'] = (bool) ($data['requires_follow_up'] ?? false);
        $data['created_by'] = $actor->id;
        $data['updated_by'] = $actor->id;

        return $data;
    }

    private function nextNoteNumber(Patient $patient): string
    {
        $next = MultidisciplinaryNote::query()->where('patient_id', $patient->id)->withTrashed()->count() + 1;

        return 'MULTI-'.now()->format('Ymd').'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
