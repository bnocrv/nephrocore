<?php

namespace App\Modules\Clinical\Services;

use App\Models\User;
use App\Modules\Clinical\Enums\TimelineEventSeverity;
use App\Modules\Clinical\Enums\TimelineEventVisibility;
use App\Modules\Clinical\Models\Patient;
use App\Modules\Clinical\Models\PatientTimelineEvent;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PatientTimelineService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly NotificationService $notifications,
    ) {}

    public function create(Patient $patient, array $data, User $actor, ?Request $request = null): PatientTimelineEvent
    {
        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientTimelineEvent {
            $event = PatientTimelineEvent::query()->create($this->payload($patient, $data, $actor));
            $this->audit('patient_timeline.created', $event, $request);
            $this->notifyIfRelevant($event);

            return $event->refresh();
        });
    }

    public function automatic(Patient $patient, array $data, ?User $actor = null, ?Model $source = null, ?Request $request = null): ?PatientTimelineEvent
    {
        if ($source && PatientTimelineEvent::query()
            ->where('source_type', $source->getMorphClass())
            ->where('source_id', $source->getKey())
            ->where('event_type', $data['event_type'])
            ->where('title', $data['title'])
            ->exists()) {
            return null;
        }

        if ($source) {
            $data['source_type'] = $source->getMorphClass();
            $data['source_id'] = $source->getKey();
        }

        $data['is_system_generated'] = true;
        $actor ??= auth()->user();

        return DB::transaction(function () use ($patient, $data, $actor, $request): PatientTimelineEvent {
            $event = PatientTimelineEvent::query()->create($this->payload($patient, $data, $actor));
            $this->audit('patient_timeline.automatic_created', $event, $request);
            $this->notifyIfRelevant($event);

            return $event->refresh();
        });
    }

    public function update(PatientTimelineEvent $event, array $data, User $actor, ?Request $request = null): PatientTimelineEvent
    {
        $old = $event->only(array_keys($data));
        $event->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit('patient_timeline.updated', $event, $request, $old);

        return $event->refresh();
    }

    public function pin(PatientTimelineEvent $event, User $actor, bool $pinned, ?Request $request = null): PatientTimelineEvent
    {
        $event->forceFill(['is_pinned' => $pinned, 'updated_by' => $actor->id])->save();
        $this->audit($pinned ? 'patient_timeline.pinned' : 'patient_timeline.unpinned', $event, $request);

        return $event->refresh();
    }

    public function markReviewed(PatientTimelineEvent $event, User $actor, ?Request $request = null): PatientTimelineEvent
    {
        $event->forceFill([
            'reviewed_at' => now(),
            'reviewed_by' => $actor->id,
            'requires_attention' => false,
            'attention_reason' => null,
            'updated_by' => $actor->id,
        ])->save();

        $this->audit('patient_timeline.reviewed', $event, $request, action: 'review');
        $this->notifications->notifyPermission('patient_timeline.advanced_view', [
            'title' => 'Evento relevante revisado',
            'message' => $event->title,
            'category' => 'clinical',
            'severity' => 'info',
            'unit_id' => $event->unit_id,
            'metadata' => ['patient_id' => $event->patient_id, 'timeline_event_id' => $event->id],
            'action_url' => route('clinical.patients.timeline.show', [$event->patient_id, $event]),
            'action_label' => 'Ver evento',
        ]);

        return $event->refresh();
    }

    public function requireAttention(PatientTimelineEvent $event, User $actor, string $reason, ?Request $request = null): PatientTimelineEvent
    {
        $event->forceFill([
            'requires_attention' => true,
            'attention_reason' => $reason,
            'priority' => max((int) $event->priority, 50),
            'updated_by' => $actor->id,
        ])->save();

        $this->audit('patient_timeline.attention_required', $event, $request, action: 'require_attention');
        $this->notifications->notifyPermission('patient_timeline.review', [
            'title' => 'Evento exige atenção clínica',
            'message' => $event->title,
            'category' => 'clinical',
            'severity' => $event->severity === 'critical' ? 'critical' : 'warning',
            'unit_id' => $event->unit_id,
            'metadata' => ['patient_id' => $event->patient_id, 'timeline_event_id' => $event->id, 'reason' => $reason],
            'action_url' => route('clinical.patients.timeline.show', [$event->patient_id, $event]),
            'action_label' => 'Revisar evento',
        ]);

        return $event->refresh();
    }

    public function clearAttention(PatientTimelineEvent $event, User $actor, ?Request $request = null): PatientTimelineEvent
    {
        $event->forceFill([
            'requires_attention' => false,
            'attention_reason' => null,
            'updated_by' => $actor->id,
        ])->save();

        $this->audit('patient_timeline.attention_cleared', $event, $request, action: 'clear_attention');

        return $event->refresh();
    }

    public function makePatientVisible(PatientTimelineEvent $event, User $actor, ?Request $request = null, ?string $friendlySummary = null): PatientTimelineEvent
    {
        $event->forceFill([
            'patient_visible' => true,
            'is_patient_visible' => true,
            'patient_friendly_summary' => $friendlySummary ?: $event->patient_friendly_summary,
            'updated_by' => $actor->id,
        ])->save();

        $this->audit('patient_timeline.patient_visible_enabled', $event, $request, action: 'make_patient_visible');

        if ($event->is_important || $event->severity === 'critical') {
            $this->notifications->notifyPermission('patient_timeline.manage_patient_visibility', [
                'title' => 'Evento importante liberado ao paciente',
                'message' => $event->title,
                'category' => 'clinical',
                'severity' => 'info',
                'unit_id' => $event->unit_id,
                'metadata' => ['patient_id' => $event->patient_id, 'timeline_event_id' => $event->id],
                'action_url' => route('clinical.patients.timeline.show', [$event->patient_id, $event]),
                'action_label' => 'Ver liberação',
            ]);
        }

        return $event->refresh();
    }

    public function hideFromPatient(PatientTimelineEvent $event, User $actor, ?Request $request = null): PatientTimelineEvent
    {
        $event->forceFill([
            'patient_visible' => false,
            'is_patient_visible' => false,
            'updated_by' => $actor->id,
        ])->save();

        $this->audit('patient_timeline.patient_visible_disabled', $event, $request, action: 'hide_from_patient');

        return $event->refresh();
    }

    public function delete(PatientTimelineEvent $event, User $actor, ?Request $request = null): void
    {
        $event->forceFill(['updated_by' => $actor->id])->save();
        $this->audit('patient_timeline.deleted', $event, $request);
        $event->delete();
    }

    private function payload(Patient $patient, array $data, ?User $actor): array
    {
        return $data + [
            'unit_id' => $patient->unit_id,
            'patient_id' => $patient->id,
            'severity' => TimelineEventSeverity::Info->value,
            'visibility' => TimelineEventVisibility::Normal->value,
            'event_occurred_at' => now(),
            'recorded_at' => now(),
            'created_by' => $actor?->id,
            'updated_by' => $actor?->id,
        ];
    }

    private function audit(string $eventName, PatientTimelineEvent $event, ?Request $request = null, array $old = [], ?string $action = null): void
    {
        $metadata = [
            'patient_id' => $event->patient_id,
            'timeline_event_id' => $event->id,
            'action' => $action,
            'category' => $event->category,
            'severity' => $event->severity,
            'visibility' => $event->visibility,
            'unit_id' => $event->unit_id,
            'requires_attention' => $event->requires_attention,
            'is_patient_visible' => $event->is_patient_visible || $event->patient_visible,
        ];

        $this->auditLogger->log([
            'event' => $eventName,
            'auditable' => $event,
            'old_values' => $old,
            'new_values' => $event->only(['title', 'category', 'severity', 'visibility', 'is_pinned', 'is_important', 'requires_attention', 'attention_reason', 'reviewed_at', 'reviewed_by', 'is_patient_visible']),
            'metadata' => $metadata,
            'request' => $request,
        ]);
    }

    private function notifyIfRelevant(PatientTimelineEvent $event): void
    {
        if ($event->severity !== 'critical' && ! $event->is_important) {
            return;
        }

        $this->notifications->notifyPermission('patient_timeline.view', [
            'title' => $event->severity === 'critical' ? 'Evento crítico no histórico' : 'Evento importante no histórico',
            'message' => $event->title,
            'category' => 'clinical',
            'severity' => $event->severity === 'critical' ? 'critical' : 'warning',
            'unit_id' => $event->unit_id,
            'metadata' => ['patient_id' => $event->patient_id, 'timeline_event_id' => $event->id],
            'action_url' => route('clinical.patients.timeline.show', [$event->patient_id, $event]),
            'action_label' => 'Ver timeline',
        ]);

        if ($event->createdBy) {
            $this->notifications->notifyUser($event->createdBy, [
                'title' => $event->severity === 'critical' ? 'Evento crítico no histórico' : 'Evento importante no histórico',
                'message' => $event->title,
                'category' => 'clinical',
                'severity' => $event->severity === 'critical' ? 'critical' : 'warning',
                'unit_id' => null,
                'metadata' => ['patient_id' => $event->patient_id, 'timeline_event_id' => $event->id],
                'action_url' => route('clinical.patients.timeline.show', [$event->patient_id, $event]),
                'action_label' => 'Ver timeline',
            ]);
        }
    }
}
