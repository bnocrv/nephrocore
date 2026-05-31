<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class PatientTimelineVisualizationService
{
    public function cards(Collection $events, Patient $patient, User $user, string $mode = 'detailed'): Collection
    {
        return $events->map(fn (PatientTimelineEvent $event): array => $this->card($event, $patient, $user, $mode));
    }

    public function groupedCards(Collection $groupedEvents, Patient $patient, User $user, string $mode = 'detailed'): Collection
    {
        return $groupedEvents->map(fn (Collection $events): Collection => $this->cards($events, $patient, $user, $mode));
    }

    public function card(PatientTimelineEvent $event, Patient $patient, User $user, string $mode = 'detailed'): array
    {
        return [
            'event' => $event,
            'mode' => $mode,
            'icon' => $event->visual_icon,
            'color' => $event->visual_color,
            'source' => $event->display_source,
            'status' => [
                'patient_visible' => (bool) ($event->is_patient_visible || $event->patient_visible),
                'requires_attention' => (bool) $event->requires_attention,
                'reviewed' => (bool) $event->reviewed_at,
                'system_generated' => (bool) $event->is_system_generated,
                'clinically_relevant' => (bool) $event->is_clinically_relevant,
            ],
            'links' => $this->links($event, $patient, $user),
            'actions' => $this->actions($event, $patient, $user),
        ];
    }

    private function actions(PatientTimelineEvent $event, Patient $patient, User $user): array
    {
        return [
            'show' => $user->can('view', $event) ? route('clinical.patients.timeline.show', [$patient, $event]) : null,
            'review' => $user->can('review', $event) ? route('clinical.patients.timeline.mark-reviewed', [$patient, $event]) : null,
            'require_attention' => $user->can('requireAttention', $event) ? route('clinical.patients.timeline.require-attention', [$patient, $event]) : null,
            'clear_attention' => $user->can('clearAttention', $event) ? route('clinical.patients.timeline.clear-attention', [$patient, $event]) : null,
            'make_patient_visible' => $user->can('managePatientVisibility', $event) ? route('clinical.patients.timeline.make-patient-visible', [$patient, $event]) : null,
            'hide_from_patient' => $user->can('managePatientVisibility', $event) ? route('clinical.patients.timeline.hide-from-patient', [$patient, $event]) : null,
        ];
    }

    private function links(PatientTimelineEvent $event, Patient $patient, User $user): array
    {
        $links = [];
        $metadata = $event->metadata ?? [];

        $this->push($links, 'Prontuário', 'file-heart', 'clinical.patients.medical-record.index', [$patient], $user->hasPermission('clinical.view'));
        $this->push($links, 'SOAP', 'file-heart', 'clinical.patients.medical-record.soap-notes.show', [$patient, $metadata['soap_note_id'] ?? $event->source_id], $user->hasPermission('soap_notes.view') && ($metadata['soap_note_id'] ?? null));
        $this->push($links, 'Prescrição', 'clipboard-list', 'clinical.patients.medical-record.prescriptions.show', [$patient, $metadata['prescription_id'] ?? $event->source_id], $user->hasPermission('medical_prescriptions.view') && ($metadata['prescription_id'] ?? null));
        $this->push($links, 'Exames', 'database', 'clinical.patients.medical-record.exams.show', [$patient, $metadata['exam_request_id'] ?? $event->source_id], $user->hasPermission('exam_requests.view') && ($metadata['exam_request_id'] ?? null));
        $this->push($links, 'Documento', 'files', 'clinical.patients.documents.show', [$patient, $metadata['document_id'] ?? $event->source_id], $user->hasPermission('patient_documents.view') && ($metadata['document_id'] ?? null));
        $this->push($links, 'Diagnóstico', 'activity', 'clinical.patients.medical-record.diagnoses.show', [$patient, $metadata['diagnosis_id'] ?? $event->source_id], $user->hasPermission('diagnoses.view') && ($metadata['diagnosis_id'] ?? null));

        return $links;
    }

    private function push(array &$links, string $label, string $icon, string $route, array $parameters, bool $allowed): void
    {
        if (! $allowed || ! Route::has($route)) {
            return;
        }

        $links[] = ['label' => $label, 'icon' => $icon, 'href' => route($route, $parameters)];
    }
}
