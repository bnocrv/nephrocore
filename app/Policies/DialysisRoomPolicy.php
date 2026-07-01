<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Dialysis\Models\DialysisRoom;

class DialysisRoomPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('dialysis_rooms.view');
    }

    public function view(User $user, DialysisRoom $room): bool
    {
        return $user->hasPermission('dialysis_rooms.view') && $this->sameUnit($room->unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('dialysis_rooms.create') && ! $user->hasRole('auditor');
    }

    public function update(User $user, DialysisRoom $room): bool
    {
        return $user->hasPermission('dialysis_rooms.update') && ! $user->hasRole('auditor') && $this->sameUnit($room->unit_id);
    }

    public function delete(User $user, DialysisRoom $room): bool
    {
        return $user->hasPermission('dialysis_rooms.delete') && ! $user->hasRole('auditor') && $this->sameUnit($room->unit_id);
    }

    private function sameUnit(int $unitId): bool
    {
        return ! session('current_unit_id') || (int) session('current_unit_id') === $unitId;
    }
}
