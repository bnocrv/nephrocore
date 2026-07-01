<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\MultidisciplinaryNoteStatus;
use App\Modules\Clinical\Models\MultidisciplinaryNote;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MultidisciplinaryNoteCorrectionService
{
    public function __construct(
        private readonly MultidisciplinaryNoteService $noteService,
        private readonly MultidisciplinaryNoteFinalizeService $finalizer,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function correct(MultidisciplinaryNote $original, array $data, User $actor, ?Request $request = null): MultidisciplinaryNote
    {
        if ($original->status !== MultidisciplinaryNoteStatus::Finalized->value) {
            throw ValidationException::withMessages(['status' => 'Somente notas finalizadas podem receber correção formal.']);
        }

        if (blank($data['correction_reason'] ?? null)) {
            throw ValidationException::withMessages(['correction_reason' => 'Informe a justificativa da correção.']);
        }

        return DB::transaction(function () use ($original, $data, $actor, $request): MultidisciplinaryNote {
            $payload = array_merge($original->only([
                'episode_id', 'discipline', 'title', 'confidentiality_level', 'subjective_summary', 'objective_findings', 'assessment', 'plan',
                'professional_notes', 'structured_data', 'is_important', 'requires_follow_up', 'follow_up_at', 'follow_up_reason', 'metadata',
            ]), $data);

            $correction = $this->noteService->createDraft($original->patient, $payload, $actor, $request);
            $correction->forceFill([
                'correction_of_id' => $original->id,
                'corrected_at' => now(),
                'corrected_by' => $actor->id,
                'correction_reason' => $data['correction_reason'],
            ])->save();
            $this->finalizer->finalize($correction->refresh(), $actor, $request);
            $correction->refresh();

            $this->noteService->audit('multidisciplinary_notes.corrected', $correction, [], $this->noteService->safe($correction), $request);
            $this->timeline->automatic($original->patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Correção de nota multidisciplinar registrada',
                'summary' => $data['correction_reason'],
                'severity' => 'warning',
                'visibility' => $this->noteService->visibilityFor($correction),
                'is_important' => true,
                'metadata' => $this->noteService->meta($correction) + ['correction_of_id' => $original->id],
            ], $actor, $correction, $request);

            $this->notifications->notifyPermission('multidisciplinary_notes.view', [
                'title' => 'Correção multidisciplinar registrada',
                'message' => "{$original->patient->display_name}: correção formal vinculada à nota original.",
                'category' => 'clinical',
                'severity' => 'warning',
                'unit_id' => $original->unit_id,
                'metadata' => $this->noteService->meta($correction) + ['correction_of_id' => $original->id],
                'action_url' => route('clinical.patients.medical-record.multidisciplinary-notes.show', [$original->patient_id, $correction]),
                'action_label' => 'Ver correção',
            ]);

            return $correction;
        });
    }
}
