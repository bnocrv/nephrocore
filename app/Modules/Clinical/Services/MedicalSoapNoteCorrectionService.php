<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\SoapNoteStatus;
use App\Modules\Clinical\Models\MedicalSoapNote;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalSoapNoteCorrectionService
{
    public function __construct(
        private readonly MedicalSoapNoteService $soapService,
        private readonly MedicalSoapNoteFinalizeService $finalizer,
        private readonly PatientTimelineService $timeline,
        private readonly NotificationService $notifications,
    ) {}

    public function correct(MedicalSoapNote $original, array $data, User $actor, ?Request $request = null): MedicalSoapNote
    {
        if ($original->status !== SoapNoteStatus::Finalized->value) {
            throw ValidationException::withMessages(['status' => 'Somente evoluções finalizadas podem receber correção formal.']);
        }

        if (blank($data['correction_reason'] ?? null)) {
            throw ValidationException::withMessages(['correction_reason' => 'Informe a justificativa da correção.']);
        }

        return DB::transaction(function () use ($original, $data, $actor, $request): MedicalSoapNote {
            $payload = array_merge($original->only([
                'episode_id', 'title', 'confidentiality_level', 'subjective', 'objective', 'assessment', 'plan',
                'main_complaint', 'current_illness_history', 'physical_exam', 'diagnostic_hypotheses',
                'clinical_impression', 'conduct', 'follow_up_plan', 'is_important', 'requires_follow_up',
                'follow_up_at', 'has_critical_alert', 'critical_alert_reason', 'metadata',
            ]), $data);

            $correction = $this->soapService->createDraft($original->patient, $payload, $actor, $request);
            $correction->forceFill([
                'correction_of_id' => $original->id,
                'corrected_at' => now(),
                'corrected_by' => $actor->id,
                'correction_reason' => $data['correction_reason'],
            ])->save();

            $this->finalizer->finalize($correction->refresh(), $actor, $request);
            $correction->refresh();

            $this->soapService->audit('soap_notes.corrected', $correction, [], $this->soapService->safe($correction), $request);
            $this->timeline->automatic($original->patient, [
                'event_type' => 'clinical_note',
                'category' => 'medical_record',
                'title' => 'Correção de evolução SOAP registrada',
                'summary' => $data['correction_reason'],
                'severity' => 'warning',
                'visibility' => $this->soapService->visibilityFor($correction),
                'is_important' => true,
                'metadata' => $this->soapService->meta($correction) + ['correction_of_id' => $original->id],
            ], $actor, $correction, $request);

            $this->notifications->notifyPermission('soap_notes.view', [
                'title' => 'Correção de evolução registrada',
                'message' => "{$original->patient->display_name}: correção formal vinculada à evolução original.",
                'category' => 'clinical',
                'severity' => 'warning',
                'unit_id' => $original->unit_id,
                'metadata' => $this->soapService->meta($correction) + ['correction_of_id' => $original->id],
                'action_url' => route('clinical.patients.medical-record.soap-notes.show', [$original->patient_id, $correction]),
                'action_label' => 'Ver correção',
            ]);

            return $correction;
        });
    }
}
