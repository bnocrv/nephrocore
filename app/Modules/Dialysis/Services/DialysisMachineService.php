<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DialysisMachineService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly DialysisMachineEventService $events) {}

    public function create(array $data, User $actor, ?Request $request = null): DialysisMachine
    {
        $data = $this->normalizeLocation($data);
        $data = $this->normalizeAvailability($data);
        $machine = DialysisMachine::query()->create($data + ['unit_id' => session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->success('dialysis_machine.created', $machine, $this->meta($machine), $request);

        return $machine->refresh();
    }

    public function update(DialysisMachine $machine, array $data, User $actor, ?Request $request = null): DialysisMachine
    {
        $old = $machine->only(array_keys($data));
        $data = $this->normalizeLocation($data, $machine->id);
        $data = $this->normalizeAvailability($data);
        $machine->fill($data + ['updated_by' => $actor->id])->save();
        $this->audit->log(['event' => 'dialysis_machine.updated', 'auditable' => $machine, 'old_values' => $old, 'new_values' => $machine->only(array_keys($data)), 'metadata' => $this->meta($machine), 'request' => $request]);

        return $machine->refresh();
    }

    public function move(DialysisMachine $machine, array $data, User $actor, ?Request $request = null): DialysisMachine
    {
        $old = $machine->only(['room_id', 'station_id', 'sector_id']);
        $data = $this->normalizeLocation($data, $machine->id);
        $machine->forceFill(['sector_id' => $data['sector_id'] ?? null, 'room_id' => $data['room_id'] ?? null, 'station_id' => $data['station_id'] ?? null, 'updated_by' => $actor->id])->save();
        $this->events->system($machine, 'relocation', 'Máquina movimentada', $actor, $request, ['old' => $old, 'new' => $machine->only(['room_id', 'station_id', 'sector_id'])]);
        $this->audit->success('dialysis_machine.moved', $machine, $this->meta($machine) + ['old_room_id' => $old['room_id'], 'old_station_id' => $old['station_id']], $request);
        $this->notifications->notifyPermission('dialysis_machines.move', ['title' => 'Máquina HD movimentada', 'message' => $machine->display_name, 'category' => 'dialysis', 'severity' => 'info', 'unit_id' => $machine->unit_id, 'metadata' => $this->meta($machine), 'action_url' => route('dialysis.machines.show', $machine), 'action_label' => 'Ver máquina']);

        return $machine->refresh();
    }

    public function retire(DialysisMachine $machine, User $actor, ?Request $request = null): DialysisMachine
    {
        $old = $machine->status;
        $machine->forceFill(['status' => DialysisMachineStatus::Retired->value, 'active' => false, 'available' => false, 'blocked' => true, 'block_reason' => 'Máquina aposentada', 'updated_by' => $actor->id])->save();
        $this->events->system($machine, 'observation', 'Máquina aposentada', $actor, $request, ['old_status' => $old, 'new_status' => 'retired']);
        $this->audit->success('dialysis_machine.retired', $machine, $this->meta($machine) + ['old_status' => $old, 'new_status' => 'retired'], $request);

        return $machine->refresh();
    }

    private function normalizeLocation(array $data, ?int $ignoreMachineId = null): array
    {
        if (! empty($data['station_id'])) {
            $station = DialysisStation::query()->with('machine')->where('unit_id', session('current_unit_id'))->findOrFail($data['station_id']);
            $existing = DialysisMachine::query()
                ->where('station_id', $station->id)
                ->where('active', true)
                ->when($ignoreMachineId, fn ($query, int $id) => $query->whereKeyNot($id))
                ->exists();
            if ($existing) {
                throw ValidationException::withMessages(['station_id' => 'A estação já possui uma máquina ativa vinculada.']);
            }
            $data['room_id'] = $station->room_id;
            $data['sector_id'] = $station->sector_id ?: $station->room?->sector_id;
        } elseif (! empty($data['room_id'])) {
            $room = DialysisRoom::query()->where('unit_id', session('current_unit_id'))->findOrFail($data['room_id']);
            $data['sector_id'] = $data['sector_id'] ?? $room->sector_id;
        }

        return $data;
    }

    private function normalizeAvailability(array $data): array
    {
        if (($data['blocked'] ?? false) || in_array($data['status'] ?? null, ['maintenance', 'calibration', 'disinfection', 'blocked', 'inactive', 'retired'], true)) {
            $data['available'] = false;
        }

        return $data;
    }

    private function meta(DialysisMachine $machine): array
    {
        return ['machine_id' => $machine->id, 'unit_id' => $machine->unit_id, 'room_id' => $machine->room_id, 'station_id' => $machine->station_id, 'new_status' => $machine->status];
    }
}
