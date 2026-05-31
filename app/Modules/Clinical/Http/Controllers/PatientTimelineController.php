<?php

namespace App\Modules\Clinical\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Clinical\Enums\TimelineEventCategory;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventType;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use App\Modules\Clinical\Http\Requests\StorePatientTimelineEventRequest;
use App\Modules\Clinical\Http\Requests\UpdatePatientTimelineEventRequest;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Clinical\Services\PatientTimelineExportService;
use App\Modules\Clinical\Services\PatientTimelineInsightService;
use App\Modules\Clinical\Services\PatientTimelineQueryService;
use App\Modules\Clinical\Services\PatientTimelineService;
use App\Modules\Clinical\Services\PatientTimelineVisualizationService;
use App\Modules\Compliance\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientTimelineController extends Controller
{
    public function index(
        Request $request,
        Patient $patient,
        PatientTimelineQueryService $query,
        PatientTimelineVisualizationService $visualization,
        PatientTimelineInsightService $insights,
        AuditLogger $auditLogger,
    ): View
    {
        $this->authorize('viewAny', [PatientTimelineEvent::class, $patient]);
        $this->authorize('advancedView', [PatientTimelineEvent::class, $patient]);

        $events = $query->paginated($patient, $request->user(), $request->all());
        $groupBy = $request->input('group_by', 'day');
        $mode = $request->input('mode', 'detailed');
        $groupedEvents = $query->grouped($events, $groupBy);
        $auditLogger->info('patient_timeline.advanced_viewed', null, ['patient_id' => $patient->id, 'unit_id' => $patient->unit_id, 'action' => 'advanced_view'], $request);

        return view('pages.clinical.patients.timeline.index', [
            'patient' => $patient,
            'events' => $events,
            'groupedEvents' => $groupedEvents,
            'timelineCards' => $visualization->groupedCards($groupedEvents, $patient, $request->user(), $mode),
            'insights' => $insights->forPatient($patient, $request->user()),
            'filterOptions' => $query->filterOptions($patient, $request->user()),
            'types' => TimelineEventType::cases(),
            'categories' => TimelineEventCategory::cases(),
            'severities' => TimelineEventSeverity::cases(),
            'visibilities' => TimelineEventVisibility::cases(),
            'filters' => $request->only(['search', 'category', 'event_type', 'severity', 'visibility', 'origin', 'created_by', 'from', 'to', 'important', 'critical', 'pinned', 'unreviewed', 'patient_visible', 'automatic', 'manual', 'requires_attention', 'mode', 'group_by']),
            'mode' => $mode,
            'groupBy' => $groupBy,
        ]);
    }

    public function create(Patient $patient): View
    {
        $this->authorize('create', [PatientTimelineEvent::class, $patient]);

        return view('pages.clinical.patients.timeline.create', $this->formData($patient, new PatientTimelineEvent()));
    }

    public function store(StorePatientTimelineEventRequest $request, Patient $patient, PatientTimelineService $timeline): RedirectResponse
    {
        $this->authorize('create', [PatientTimelineEvent::class, $patient]);
        $event = $timeline->create($patient, $this->normalized($request->validated()), $request->user(), $request);

        return redirect()->route('clinical.patients.timeline.show', [$patient, $event])->with('success', 'Evento registrado na timeline.');
    }

    public function show(Request $request, Patient $patient, PatientTimelineEvent $event, AuditLogger $auditLogger): View
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('view', $event);

        if ($event->visibility === 'confidential') {
            $auditLogger->warning('patient_timeline.confidential_viewed', $event, $this->meta($event), $request);
        } elseif ($event->visibility === 'restricted') {
            $auditLogger->info('patient_timeline.restricted_viewed', $event, $this->meta($event), $request);
        }

        return view('pages.clinical.patients.timeline.show', ['patient' => $patient, 'event' => $event->load('createdBy', 'updatedBy')]);
    }

    public function edit(Patient $patient, PatientTimelineEvent $event): View
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('update', $event);

        return view('pages.clinical.patients.timeline.edit', $this->formData($patient, $event));
    }

    public function update(UpdatePatientTimelineEventRequest $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('update', $event);
        $timeline->update($event, $this->normalized($request->validated()), $request->user(), $request);

        return redirect()->route('clinical.patients.timeline.show', [$patient, $event])->with('success', 'Evento atualizado.');
    }

    public function pin(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('pin', $event);
        $timeline->pin($event, $request->user(), true, $request);

        return back()->with('success', 'Evento fixado.');
    }

    public function unpin(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('pin', $event);
        $timeline->pin($event, $request->user(), false, $request);

        return back()->with('success', 'Evento desafixado.');
    }

    public function markReviewed(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('review', $event);
        $timeline->markReviewed($event, $request->user(), $request);

        return back()->with('success', 'Evento marcado como revisado.');
    }

    public function requireAttention(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('requireAttention', $event);
        $data = $request->validate(['attention_reason' => ['required', 'string', 'max:255']]);
        $timeline->requireAttention($event, $request->user(), $data['attention_reason'], $request);

        return back()->with('warning', 'Evento sinalizado como atenção clínica.');
    }

    public function clearAttention(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('clearAttention', $event);
        $timeline->clearAttention($event, $request->user(), $request);

        return back()->with('success', 'Sinalização de atenção removida.');
    }

    public function makePatientVisible(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('managePatientVisibility', $event);
        abort_if($event->visibility === 'confidential' && ! $request->user()->isMaster(), 422, 'Evento confidencial exige perfil master para liberação.');
        $data = $request->validate(['patient_friendly_summary' => ['nullable', 'string', 'max:2000']]);
        $timeline->makePatientVisible($event, $request->user(), $request, $data['patient_friendly_summary'] ?? null);

        return back()->with('success', 'Evento liberado ao portal do paciente.');
    }

    public function hideFromPatient(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('managePatientVisibility', $event);
        $timeline->hideFromPatient($event, $request->user(), $request);

        return back()->with('success', 'Evento ocultado do portal do paciente.');
    }

    public function export(Request $request, Patient $patient, PatientTimelineExportService $export, AuditLogger $auditLogger): StreamedResponse
    {
        $this->authorize('export', [PatientTimelineEvent::class, $patient]);
        $auditLogger->success('patient_timeline.exported', null, ['patient_id' => $patient->id, 'unit_id' => $patient->unit_id, 'action' => 'export'], $request);

        return $export->csv($patient, $request->user(), $request->all());
    }

    public function print(Request $request, Patient $patient, PatientTimelineExportService $export, AuditLogger $auditLogger): View
    {
        $this->authorize('print', [PatientTimelineEvent::class, $patient]);
        $auditLogger->info('patient_timeline.printed', null, ['patient_id' => $patient->id, 'unit_id' => $patient->unit_id, 'action' => 'print'], $request);

        return view('pages.clinical.patients.timeline.print', $export->printData($patient, $request->user(), $request->all()));
    }

    public function destroy(Request $request, Patient $patient, PatientTimelineEvent $event, PatientTimelineService $timeline): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        $this->authorize('delete', $event);
        $timeline->delete($event, $request->user(), $request);

        return redirect()->route('clinical.patients.timeline.index', $patient)->with('warning', 'Evento removido da timeline.');
    }

    public function portalVisibility(Request $request, Patient $patient, PatientTimelineEvent $event, AuditLogger $auditLogger): RedirectResponse
    {
        $this->assertPatientEvent($patient, $event);
        abort_unless($request->user()?->hasPermission('patient_portal.manage_visibility'), 403);
        $data = $request->validate([
            'patient_visible' => ['nullable', 'boolean'],
            'patient_visible_from' => ['nullable', 'date'],
            'patient_visible_until' => ['nullable', 'date', 'after_or_equal:patient_visible_from'],
        ]);
        abort_if($event->visibility === 'confidential' && $request->boolean('patient_visible'), 422, 'Evento confidencial não pode ser liberado ao paciente.');
        $event->forceFill([
            'patient_visible' => $request->boolean('patient_visible'),
            'is_patient_visible' => $request->boolean('patient_visible'),
            'patient_visible_from' => $data['patient_visible_from'] ?? null,
            'patient_visible_until' => $data['patient_visible_until'] ?? null,
            'updated_by' => $request->user()->id,
        ])->save();
        $auditLogger->success('patient_portal.timeline_visibility_changed', $event, ['patient_id' => $patient->id, 'timeline_event_id' => $event->id, 'unit_id' => $event->unit_id, 'patient_visible' => $event->patient_visible], $request);

        return back()->with('success', 'Visibilidade no portal atualizada.');
    }

    private function formData(Patient $patient, PatientTimelineEvent $event): array
    {
        return [
            'patient' => $patient,
            'event' => $event,
            'types' => TimelineEventType::cases(),
            'categories' => TimelineEventCategory::cases(),
            'severities' => TimelineEventSeverity::cases(),
            'visibilities' => TimelineEventVisibility::cases(),
        ];
    }

    private function normalized(array $data): array
    {
        $data['is_important'] = (bool) ($data['is_important'] ?? false);
        $data['is_pinned'] = (bool) ($data['is_pinned'] ?? false);

        return $data;
    }

    private function assertPatientEvent(Patient $patient, PatientTimelineEvent $event): void
    {
        abort_unless((int) $event->patient_id === (int) $patient->id, 404);
    }

    private function meta(PatientTimelineEvent $event): array
    {
        return ['patient_id' => $event->patient_id, 'timeline_event_id' => $event->id, 'category' => $event->category, 'severity' => $event->severity, 'visibility' => $event->visibility, 'unit_id' => $event->unit_id];
    }
}
