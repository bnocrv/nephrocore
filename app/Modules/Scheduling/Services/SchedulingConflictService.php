<?php

namespace App\Modules\Scheduling\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Scheduling\Enums\SchedulingConflictStatus;
use App\Modules\Scheduling\Enums\SchedulingSeverity;
use App\Modules\Scheduling\Models\SchedulingConflict;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SchedulingConflictService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications) {}

    public function create(array $payload, array $context = [], ?User $actor = null): SchedulingConflict
    {
        $conflict = SchedulingConflict::query()->create($payload + [
            'unit_id' => $context['unit_id'],
            'context_type' => $context['context_type'],
            'patient_id' => $context['patient_id'] ?? null,
            'professional_id' => $context['professional_id'] ?? null,
            'room_id' => $context['room_id'] ?? null,
            'station_id' => $context['station_id'] ?? null,
            'machine_id' => $context['machine_id'] ?? null,
            'starts_at' => $context['starts_at'] ?? null,
            'ends_at' => $context['ends_at'] ?? null,
            'status' => SchedulingConflictStatus::Open->value,
            'metadata' => ['rule' => $context['rule_code'] ?? null] + ($payload['metadata'] ?? []),
            'created_by' => $actor?->id,
        ]);

        $this->audit->warning('scheduling.conflict_created', $conflict, $this->meta($conflict));
        if ($conflict->severity === SchedulingSeverity::Critical || $conflict->severity === SchedulingSeverity::Critical->value) {
            $this->notifications->notifyPermission('scheduling_conflicts.view', [
                'title' => 'Conflito crítico de agendamento',
                'message' => $conflict->title,
                'category' => 'operational',
                'severity' => 'critical',
                'unit_id' => $conflict->unit_id,
                'metadata' => $this->meta($conflict),
            ]);
        }

        return $conflict;
    }

    public function resolve(SchedulingConflict $conflict, User $actor, string $notes): SchedulingConflict
    {
        return $this->transition($conflict, $actor, SchedulingConflictStatus::Resolved, $notes, 'scheduling.conflict_resolved');
    }

    public function ignore(SchedulingConflict $conflict, User $actor, string $notes): SchedulingConflict
    {
        return $this->transition($conflict, $actor, SchedulingConflictStatus::Ignored, $notes, 'scheduling.conflict_ignored');
    }

    public function override(SchedulingConflict $conflict, User $actor, string $notes): SchedulingConflict
    {
        if (! $actor->hasPermission('scheduling_conflicts.override')) {
            throw ValidationException::withMessages(['resolution_notes' => 'Override exige permissão específica.']);
        }
        if (($conflict->severity === SchedulingSeverity::Critical || $conflict->severity === SchedulingSeverity::Critical->value) && ! $actor->hasAnyRole('master', 'administrator')) {
            throw ValidationException::withMessages(['resolution_notes' => 'Conflito crítico só pode ser sobrescrito por master ou administrador.']);
        }

        $updated = $this->transition($conflict, $actor, SchedulingConflictStatus::Overridden, $notes, 'scheduling.conflict_overridden');
        $this->notifications->notifyPermission('scheduling_conflicts.view', [
            'title' => 'Conflito sobrescrito',
            'message' => $conflict->title,
            'category' => 'operational',
            'severity' => 'warning',
            'unit_id' => $conflict->unit_id,
            'metadata' => $this->meta($conflict) + ['overridden_by' => $actor->id],
        ]);

        return $updated;
    }

    private function transition(SchedulingConflict $conflict, User $actor, SchedulingConflictStatus $status, string $notes, string $event): SchedulingConflict
    {
        return DB::transaction(function () use ($conflict, $actor, $status, $notes, $event): SchedulingConflict {
            $conflict->forceFill([
                'status' => $status->value,
                'resolved_at' => now(),
                'resolved_by' => $actor->id,
                'resolution_notes' => $notes,
            ])->save();

            $this->audit->success($event, $conflict, $this->meta($conflict) + ['notes' => $notes]);

            return $conflict->refresh();
        });
    }

    private function meta(SchedulingConflict $conflict): array
    {
        return ['conflict_id' => $conflict->id, 'context_type' => $conflict->context_type?->value ?? $conflict->context_type, 'severity' => $conflict->severity?->value ?? $conflict->severity, 'unit_id' => $conflict->unit_id];
    }
}
