<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use App\Modules\Dialysis\Models\DialysisMachine;
use Illuminate\Http\Request;

class DialysisMachineAvailabilityService
{
    public function __construct(private readonly DialysisMachineEventService $events, private readonly NotificationService $notifications, private readonly AuditLogger $audit) {}

    public function changeStatus(DialysisMachine $machine, string $status, User $actor, ?Request $request = null, ?string $reason = null): DialysisMachine
    {
        $old = $machine->status;
        $blocked = in_array($status, [DialysisMachineStatus::Blocked->value, DialysisMachineStatus::Maintenance->value, DialysisMachineStatus::Calibration->value, DialysisMachineStatus::Inactive->value, DialysisMachineStatus::Retired->value], true);
        $machine->forceFill(['status' => $status, 'available' => $status === DialysisMachineStatus::Available->value && ! $machine->blocked, 'blocked' => $status === DialysisMachineStatus::Blocked->value ? true : ($blocked ? $machine->blocked : false), 'block_reason' => $reason ?: $machine->block_reason, 'active' => $status !== DialysisMachineStatus::Retired->value, 'updated_by' => $actor->id])->save();
        $this->events->system($machine, 'observation', "Status alterado para {$machine->display_status}", $actor, $request, ['old_status' => $old, 'new_status' => $status]);
        $this->audit->success('dialysis_machine.status_changed', $machine, ['machine_id' => $machine->id, 'unit_id' => $machine->unit_id, 'room_id' => $machine->room_id, 'station_id' => $machine->station_id, 'old_status' => $old, 'new_status' => $status], $request);

        return $machine->refresh();
    }

    public function block(DialysisMachine $machine, User $actor, ?Request $request = null, ?string $reason = null): DialysisMachine
    {
        $machine->forceFill(['status' => DialysisMachineStatus::Blocked->value, 'blocked' => true, 'available' => false, 'block_reason' => $reason ?: 'Bloqueio operacional', 'updated_by' => $actor->id])->save();
        $this->events->system($machine, 'block', 'Máquina bloqueada', $actor, $request, ['new_status' => 'blocked']);
        $this->audit->success('dialysis_machine.blocked', $machine, ['machine_id' => $machine->id, 'unit_id' => $machine->unit_id, 'room_id' => $machine->room_id, 'station_id' => $machine->station_id, 'old_status' => null, 'new_status' => 'blocked'], $request);
        $this->notifications->notifyPermission('dialysis_machines.block', ['title' => 'Máquina HD bloqueada', 'message' => $machine->display_name, 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $machine->unit_id, 'metadata' => ['machine_id' => $machine->id], 'action_url' => route('dialysis.machines.show', $machine), 'action_label' => 'Ver máquina']);

        return $machine->refresh();
    }

    public function unblock(DialysisMachine $machine, User $actor, ?Request $request = null): DialysisMachine
    {
        $machine->forceFill(['status' => DialysisMachineStatus::Available->value, 'blocked' => false, 'available' => true, 'block_reason' => null, 'updated_by' => $actor->id])->save();
        $this->events->system($machine, 'unblock', 'Máquina desbloqueada', $actor, $request, ['new_status' => 'available']);
        $this->audit->success('dialysis_machine.unblocked', $machine, ['machine_id' => $machine->id, 'unit_id' => $machine->unit_id, 'room_id' => $machine->room_id, 'station_id' => $machine->station_id, 'old_status' => null, 'new_status' => 'available'], $request);

        return $machine->refresh();
    }

    public function maintenance(DialysisMachine $machine, User $actor, ?Request $request = null): DialysisMachine
    {
        return $this->changeStatus($machine, DialysisMachineStatus::Maintenance->value, $actor, $request, 'Manutenção');
    }

    public function calibration(DialysisMachine $machine, User $actor, ?Request $request = null): DialysisMachine
    {
        return $this->changeStatus($machine, DialysisMachineStatus::Calibration->value, $actor, $request, 'Calibração');
    }

    public function disinfection(DialysisMachine $machine, User $actor, ?Request $request = null): DialysisMachine
    {
        return $this->changeStatus($machine, DialysisMachineStatus::Disinfection->value, $actor, $request, 'Desinfecção');
    }
}
