<?php

namespace App\Modules\Dialysis\Services;

use App\Models\User;
use App\Modules\Dialysis\Enums\HemodialysisSchedulePriority;
use App\Modules\Dialysis\Enums\HemodialysisScheduleSlotStatus;
use App\Modules\Dialysis\Enums\HemodialysisScheduleSlotType;
use App\Modules\Dialysis\Models\HemodialysisScheduleSlot;

class HemodialysisScheduleSlotService
{
    public function create(array $data, User $actor): HemodialysisScheduleSlot
    {
        return HemodialysisScheduleSlot::query()->create($data + ['unit_id' => (int) session('current_unit_id'), 'slot_type' => HemodialysisScheduleSlotType::Fixed->value, 'status' => HemodialysisScheduleSlotStatus::Reserved->value, 'priority' => HemodialysisSchedulePriority::Routine->value, 'created_by' => $actor->id, 'updated_by' => $actor->id]);
    }
}
