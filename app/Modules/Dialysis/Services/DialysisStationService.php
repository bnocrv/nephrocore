<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Compliance\Services\AuditLogger;
use App\Modules\Core\Services\NotificationService;
use App\Modules\Dialysis\Enums\DialysisRoomStatus;
use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Models\DialysisRoom;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DialysisStationService
{
    public function __construct(private readonly AuditLogger $audit, private readonly NotificationService $notifications, private readonly DialysisCapacityService $capacity) {}

    public function create(array $data, User $actor, ?Request $request = null): DialysisStation
    {
        $room = DialysisRoom::query()->findOrFail($data['room_id']);
        $data = $this->normalizeAvailability($data, $room);
        $station = DialysisStation::query()->create($data + ['unit_id' => $room->unit_id, 'sector_id' => $data['sector_id'] ?? $room->sector_id, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
        $this->capacity->refreshRoomCapacity($room);
        $this->audit->success('dialysis_station.created', $station, ['unit_id' => $station->unit_id, 'sector_id' => $station->sector_id, 'room_id' => $station->room_id, 'station_id' => $station->id], $request);

        return $station->refresh();
    }

    public function update(DialysisStation $station, array $data, User $actor, ?Request $request = null): DialysisStation
    {
        $room = DialysisRoom::query()->findOrFail($data['room_id'] ?? $station->room_id);
        $old = $station->only(array_keys($data));
        $data = $this->normalizeAvailability($data, $room);
        $station->fill($data + ['unit_id' => $room->unit_id, 'sector_id' => $data['sector_id'] ?? $room->sector_id, 'updated_by' => $actor->id])->save();
        $this->capacity->refreshRoomCapacity($room);
        $this->audit->log(['event' => 'dialysis_station.updated', 'auditable' => $station, 'old_values' => $old, 'new_values' => $station->only(array_keys($data)), 'metadata' => ['unit_id' => $station->unit_id, 'sector_id' => $station->sector_id, 'room_id' => $station->room_id, 'station_id' => $station->id], 'request' => $request]);

        return $station->refresh();
    }

    public function changeStatus(DialysisStation $station, string $status, User $actor, ?Request $request = null): DialysisStation
    {
        $old = $station->status;
        $available = $status === DialysisStationStatus::Available->value && $station->room?->status === DialysisRoomStatus::Operational->value && $station->room?->active;
        $station->forceFill(['status' => $status, 'available' => $available, 'active' => $status !== DialysisStationStatus::Inactive->value, 'updated_by' => $actor->id])->save();
        $this->audit->success('dialysis_station.status_changed', $station, ['unit_id' => $station->unit_id, 'sector_id' => $station->sector_id, 'room_id' => $station->room_id, 'station_id' => $station->id, 'old_status' => $old, 'new_status' => $status], $request);
        $this->notifyStatus($station, $old);
        $this->notifyCapacityIfCritical();

        return $station->refresh();
    }

    public function block(DialysisStation $station, User $actor, ?Request $request = null): DialysisStation
    {
        return $this->changeStatus($station, DialysisStationStatus::Blocked->value, $actor, $request);
    }

    public function unblock(DialysisStation $station, User $actor, ?Request $request = null): DialysisStation
    {
        return $this->changeStatus($station, DialysisStationStatus::Available->value, $actor, $request);
    }

    public function maintenance(DialysisStation $station, User $actor, ?Request $request = null): DialysisStation
    {
        return $this->changeStatus($station, DialysisStationStatus::Maintenance->value, $actor, $request);
    }

    public function available(DialysisStation $station, User $actor, ?Request $request = null): DialysisStation
    {
        return $this->changeStatus($station, DialysisStationStatus::Available->value, $actor, $request);
    }

    private function normalizeAvailability(array $data, DialysisRoom $room): array
    {
        if (($data['status'] ?? null) === DialysisStationStatus::Available->value && ($room->status !== DialysisRoomStatus::Operational->value || ! $room->active)) {
            throw ValidationException::withMessages(['status' => 'Sala inativa/restrita não aceita posição disponível.']);
        }

        if (in_array($data['status'] ?? null, [DialysisStationStatus::Maintenance->value, DialysisStationStatus::Blocked->value, DialysisStationStatus::Inactive->value], true)) {
            $data['available'] = false;
        } elseif (($data['status'] ?? null) === DialysisStationStatus::Available->value) {
            $data['available'] = true;
        }

        return $data;
    }

    private function notifyStatus(DialysisStation $station, ?string $old): void
    {
        if ($station->status !== DialysisStationStatus::Maintenance->value) {
            return;
        }
        $this->notifications->notifyPermission('dialysis_stations.change_status', ['title' => 'Posição em manutenção', 'message' => "{$station->name} foi colocada em manutenção.", 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => $station->unit_id, 'metadata' => ['station_id' => $station->id, 'old_status' => $old], 'action_url' => route('dialysis.stations.show', $station), 'action_label' => 'Ver posição']);
    }

    private function notifyCapacityIfCritical(): void
    {
        $summary = $this->capacity->summary();
        if (($summary['stations'] ?? 0) > 0 && ($summary['operational_rate'] ?? 100) < 50) {
            $this->notifications->notifyPermission('dialysis_facility.manage', ['title' => 'Capacidade HD crítica', 'message' => 'Menos de 50% das posições estão disponíveis.', 'category' => 'dialysis', 'severity' => 'critical', 'unit_id' => session('current_unit_id'), 'metadata' => $summary, 'action_url' => route('dialysis.facility.index'), 'action_label' => 'Ver capacidade']);
        }
        if (($summary['isolation'] ?? 0) === 0) {
            $this->notifications->notifyPermission('dialysis_facility.manage', ['title' => 'Isolamento indisponível', 'message' => 'Não há posição de isolamento disponível.', 'category' => 'dialysis', 'severity' => 'warning', 'unit_id' => session('current_unit_id'), 'metadata' => $summary, 'action_url' => route('dialysis.facility.map'), 'action_label' => 'Ver mapa']);
        }
    }
}
