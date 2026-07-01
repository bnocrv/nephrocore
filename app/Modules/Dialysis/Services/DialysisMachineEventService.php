<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisMachineEventSeverity;
use App\Modules\Dialysis\Enums\DialysisMachineEventStatus;
use App\Modules\Dialysis\Enums\DialysisMachineEventType;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisMachineEvent;
use Illuminate\Http\Request;

class DialysisMachineEventService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(DialysisMachine $machine, array $data, User $actor, ?Request $request = null): DialysisMachineEvent
    {
        $event = DialysisMachineEvent::query()->create($data + ['unit_id' => $machine->unit_id, 'machine_id' => $machine->id, 'occurred_at' => now(), 'status' => DialysisMachineEventStatus::Open->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->applyMachineDates($machine, $event);
        $this->audit->success('dialysis_machine_event.created', $event, $this->meta($machine, ['event_type' => $event->event_type]), $request);
        if ($event->severity === DialysisMachineEventSeverity::Critical->value || $event->event_type === DialysisMachineEventType::Failure->value) {
            $this->notifications->notifyPermission('dialysis_machine_events.resolve', ['title' => 'Evento técnico crítico em máquina HD', 'message' => $event->title, 'category' => 'dialysis', 'severity' => 'critical', 'unit_id' => $machine->unit_id, 'metadata' => ['machine_id' => $machine->id, 'event_id' => $event->id], 'action_url' => route('dialysis.machines.events.show', [$machine, $event]), 'action_label' => 'Ver evento']);
        }

        return $event->refresh();
    }

    public function resolve(DialysisMachineEvent $event, array $data, User $actor, ?Request $request = null): DialysisMachineEvent
    {
        $event->forceFill(['status' => DialysisMachineEventStatus::Completed->value, 'resolved_at' => now(), 'resolution_notes' => $data['resolution_notes'] ?? null, 'updated_by' => $actor->id])->save();
        $this->audit->success('dialysis_machine_event.resolved', $event, $this->meta($event->machine, ['event_type' => $event->event_type]), $request);

        return $event->refresh();
    }

    public function system(DialysisMachine $machine, string $type, string $title, User $actor, ?Request $request = null, array $metadata = []): DialysisMachineEvent
    {
        return $this->create($machine, ['event_type' => $type, 'severity' => 'info', 'title' => $title, 'occurred_at' => now(), 'status' => DialysisMachineEventStatus::Completed->value, 'metadata' => $metadata], $actor, $request);
    }

    private function applyMachineDates(DialysisMachine $machine, DialysisMachineEvent $event): void
    {
        $updates = [];
        if ($event->event_type === DialysisMachineEventType::PreventiveMaintenance->value) {
            $updates = ['last_preventive_maintenance_at' => $event->occurred_at, 'next_preventive_maintenance_at' => $event->next_due_at];
        }
        if ($event->event_type === DialysisMachineEventType::CorrectiveMaintenance->value) {
            $updates = ['last_corrective_maintenance_at' => $event->occurred_at];
        }
        if ($event->event_type === DialysisMachineEventType::Calibration->value) {
            $updates = ['last_calibration_at' => $event->occurred_at, 'next_calibration_at' => $event->next_due_at];
        }
        if ($event->event_type === DialysisMachineEventType::Disinfection->value) {
            $updates = ['last_disinfection_at' => $event->occurred_at];
        }
        if ($updates) {
            $machine->forceFill($updates)->save();
        }
    }

    private function meta(DialysisMachine $machine, array $extra = []): array
    {
        return ['machine_id' => $machine->id, 'unit_id' => $machine->unit_id, 'room_id' => $machine->room_id, 'station_id' => $machine->station_id] + $extra;
    }
}
