<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteConfidentiality;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MultidisciplinaryNoteFinalizeService
{
    public function __construct(
        private readonly MultidisciplinaryNoteService $noteService,
        private readonly MultidisciplinaryNoteSummaryService $summary,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function finalize(MultidisciplinaryNote $note, User $actor, ?Request $request = null): MultidisciplinaryNote
    {
        if ($note->status !== MultidisciplinaryNoteStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Somente rascunhos podem ser finalizados.']);
        }

        if (blank($note->assessment) && blank($note->plan) && blank($note->professional_notes)) {
            throw ValidationException::withMessages(['assessment' => 'Para finalizar, preencha Avaliação, Plano ou Notas profissionais.']);
        }

        $this->noteService->validateDisciplinePermission($note->discipline, $actor);

        return DB::transaction(function () use ($note, $actor, $request): MultidisciplinaryNote {
            $entry = $this->entryFor($note, $actor);
            $note->forceFill([
                'medical_record_entry_id' => $entry->id,
                'status' => MultidisciplinaryNoteStatus::Finalized->value,
                'finalized_at' => now(),
                'finalized_by' => $actor->id,
                'updated_by' => $actor->id,
            ])->save();
            $note->refresh();

            $this->noteService->audit('multidisciplinary_notes.finalized', $note, [], $this->noteService->safe($note), $request);
            $this->timeline->automatic($note->patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Nota multidisciplinar finalizada',
                'summary' => $this->summary->timelineSummary($note),
                'severity' => $this->summary->alertTone($note),
                'visibility' => $this->noteService->visibilityFor($note),
                'is_important' => $note->is_important,
                'metadata' => $this->noteService->meta($note),
            ], $actor, $note, $request);

            if ($note->requires_follow_up && $note->follow_up_at) {
                $this->timeline->automatic($note->patient, [
                    'event_type' => 'follow_up',
                    'category' => 'medical_record',
                    'title' => 'Follow-up multidisciplinar definido',
                    'summary' => $note->follow_up_reason ?: 'Nota multidisciplinar requer acompanhamento.',
                    'severity' => 'warning',
                    'visibility' => $this->noteService->visibilityFor($note),
                    'is_important' => true,
                    'event_occurred_at' => $note->follow_up_at,
                    'metadata' => $this->noteService->meta($note),
                ], $actor, $note, $request);
            }

            $this->notifyIfRelevant($note);

            return $note;
        });
    }

    private function entryFor(MultidisciplinaryNote $note, User $actor): MedicalRecordEntry
    {
        $payload = [
            'unit_id' => $note->unit_id,
            'patient_id' => $note->patient_id,
            'medical_record_id' => $note->medical_record_id,
            'episode_id' => $note->episode_id,
            'category' => 'multidisciplinary',
            'entry_type' => $note->discipline === 'nursing' ? 'nursing_note' : 'clinical_note',
            'title' => $note->title ?: 'Evolução multidisciplinar - '.$note->display_discipline,
            'content' => $this->summary->content($note),
            'status' => 'finalized',
            'is_signed' => false,
            'recorded_at' => now(),
            'metadata' => ['multidisciplinary_note_id' => $note->id, 'discipline' => $note->discipline, 'note_number' => $note->note_number],
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ];

        if ($note->medical_record_entry_id) {
            $entry = MedicalRecordEntry::query()->findOrFail($note->medical_record_entry_id);
            $entry->fill($payload)->save();

            return $entry;
        }

        return MedicalRecordEntry::query()->create($payload);
    }

    private function notifyIfRelevant(MultidisciplinaryNote $note): void
    {
        if ($note->is_important || $note->requires_follow_up || $note->confidentiality_level === MultidisciplinaryNoteConfidentiality::Confidential->value) {
            $this->notifications->notifyPermission('multidisciplinary_notes.view', [
                'title' => $note->requires_follow_up ? 'Follow-up multidisciplinar definido' : 'Nota multidisciplinar relevante',
                'message' => "{$note->patient->display_name}: {$note->display_discipline}",
                'category' => 'clinical',
                'severity' => $note->is_important ? 'warning' : 'info',
                'unit_id' => $note->unit_id,
                'metadata' => $this->noteService->meta($note),
                'action_url' => route('clinical.patients.medical-record.multidisciplinary-notes.show', [$note->patient_id, $note]),
                'action_label' => 'Ver nota',
            ]);
        }
    }
}
