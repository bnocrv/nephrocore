<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\SoapNoteConfidentiality;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Clinical\Models\MedicalRecordEntry;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalSoapNoteFinalizeService
{
    public function __construct(
        private readonly MedicalSoapNoteService $soapService,
        private readonly MedicalSoapNoteSummaryService $summary,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function finalize(MedicalSoapNote $note, User $actor, ?Request $request = null): MedicalSoapNote
    {
        if ($note->status !== SoapNoteStatus::Draft->value) {
            throw ValidationException::withMessages(['status' => 'Somente rascunhos podem ser finalizados.']);
        }

        if (blank($note->assessment) && blank($note->plan)) {
            throw ValidationException::withMessages(['assessment' => 'Para finalizar, preencha pelo menos Avaliação ou Plano.']);
        }

        return DB::transaction(function () use ($note, $actor, $request): MedicalSoapNote {
            $entry = $this->entryFor($note, $actor);

            $note->forceFill([
                'medical_record_entry_id' => $entry->id,
                'status' => SoapNoteStatus::Finalized->value,
                'finalized_at' => now(),
                'finalized_by' => $actor->id,
                'updated_by' => $actor->id,
            ])->save();

            $note->refresh();

            $this->soapService->audit('soap_notes.finalized', $note, [], $this->soapService->safe($note), $request);
            $this->timeline->automatic($note->patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Evolução médica SOAP finalizada',
                'summary' => $this->summary->timelineSummary($note),
                'severity' => $this->summary->alertTone($note),
                'visibility' => $this->soapService->visibilityFor($note),
                'is_important' => $note->is_important || $note->has_critical_alert,
                'metadata' => $this->soapService->meta($note),
            ], $actor, $note, $request);

            if ($note->requires_follow_up && $note->follow_up_at) {
                $this->timeline->automatic($note->patient, [
                    'event_type' => 'follow_up',
                    'category' => 'medical_record',
                    'title' => 'Follow-up médico definido',
                    'summary' => $note->follow_up_plan ?: 'Evolução SOAP requer acompanhamento.',
                    'severity' => 'warning',
                    'visibility' => $this->soapService->visibilityFor($note),
                    'is_important' => true,
                    'event_occurred_at' => $note->follow_up_at,
                    'metadata' => $this->soapService->meta($note),
                ], $actor, $note, $request);
            }

            $this->notifyIfRelevant($note);

            return $note;
        });
    }

    private function entryFor(MedicalSoapNote $note, User $actor): MedicalRecordEntry
    {
        $payload = [
            'unit_id' => $note->unit_id,
            'patient_id' => $note->patient_id,
            'medical_record_id' => $note->medical_record_id,
            'episode_id' => $note->episode_id,
            'category' => 'medical',
            'entry_type' => 'clinical_note',
            'title' => $note->title ?: 'Evolução médica SOAP',
            'content' => $this->summary->content($note),
            'status' => 'finalized',
            'is_signed' => false,
            'recorded_at' => now(),
            'metadata' => ['soap_note_id' => $note->id, 'note_number' => $note->note_number],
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

    private function notifyIfRelevant(MedicalSoapNote $note): void
    {
        if ($note->is_important || $note->has_critical_alert) {
            $this->notifications->notifyPermission('soap_notes.view', [
                'title' => $note->has_critical_alert ? 'Evolução SOAP com alerta crítico' : 'Evolução SOAP importante',
                'message' => "{$note->patient->display_name}: ".($note->title ?: 'Evolução médica SOAP'),
                'category' => 'clinical',
                'severity' => $note->has_critical_alert ? 'critical' : 'warning',
                'unit_id' => $note->unit_id,
                'metadata' => $this->soapService->meta($note),
                'action_url' => route('clinical.patients.medical-record.soap-notes.show', [$note->patient_id, $note]),
                'action_label' => 'Ver evolução',
            ]);
        }

        if ($note->requires_follow_up) {
            $this->notifications->notifyPermission('soap_notes.view', [
                'title' => 'Follow-up médico definido',
                'message' => "{$note->patient->display_name}: acompanhamento em ".$note->follow_up_at?->format('d/m/Y H:i'),
                'category' => 'clinical',
                'severity' => 'warning',
                'unit_id' => $note->unit_id,
                'metadata' => $this->soapService->meta($note),
                'action_url' => route('clinical.patients.medical-record.soap-notes.show', [$note->patient_id, $note]),
                'action_label' => 'Ver evolução',
            ]);
        }

        if ($note->confidentiality_level === SoapNoteConfidentiality::Confidential->value) {
            $this->notifications->notifyPermission('soap_notes.view_confidential', [
                'title' => 'Evolução confidencial finalizada',
                'message' => "{$note->patient->display_name}: registro restrito no prontuário.",
                'category' => 'clinical',
                'severity' => 'info',
                'unit_id' => $note->unit_id,
                'metadata' => $this->soapService->meta($note),
                'action_url' => route('clinical.patients.medical-record.soap-notes.show', [$note->patient_id, $note]),
                'action_label' => 'Ver evolução',
            ]);
        }
    }
}
