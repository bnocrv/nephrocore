<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Models\DialysisRoom;
use Illuminate\Http\Request;

class DialysisRoomService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly DialysisCapacityService $capacity) {}

    public function create(array $data, User $actor, ?Request $request = null): DialysisRoom
    {
        $room = DialysisRoom::query()->create($data + ['unit_id' => session('current_unit_id'), 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->audit->success('dialysis_room.created', $room, ['unit_id' => $room->unit_id, 'room_id' => $room->id, 'sector_id' => $room->sector_id], $request);
        $this->notifyRestricted($room);

        return $room->refresh();
    }

    public function update(DialysisRoom $room, array $data, User $actor, ?Request $request = null): DialysisRoom
    {
        $old = $room->only(array_keys($data));
        $room->fill($data + ['updated_by' => $actor->id])->save();

        if ($this->capacity->roomIsUnavailable($room)) {
            $room->stations()->update(['available' => false]);
        }

        $this->capacity->refreshRoomCapacity($room);
        $this->audit->log(['event' => 'dialysis_room.updated', 'auditable' => $room, 'old_values' => $old, 'new_values' => $room->only(array_keys($data)), 'metadata' => ['unit_id' => $room->unit_id, 'room_id' => $room->id, 'sector_id' => $room->sector_id, 'old_status' => $old['status'] ?? null, 'new_status' => $room->status], 'request' => $request]);
        $this->notifyRestricted($room);

        return $room->refresh();
    }

    private function notifyRestricted(DialysisRoom $room): void
    {
        if (! in_array($room->status, [DialysisRoomStatus::Restricted->value, DialysisRoomStatus::Inactive->value], true)) {
            return;
        }

        $this->notifications->notifyPermission('dialysis_facility.manage', [
            'title' => 'Sala de HD restrita/inativa',
            'message' => "{$room->name} está {$room->display_status}.",
            'category' => 'dialysis',
            'severity' => 'warning',
            'unit_id' => $room->unit_id,
            'metadata' => ['room_id' => $room->id],
            'action_url' => route('dialysis.rooms.show', $room),
            'action_label' => 'Ver sala',
        ]);
    }
}
