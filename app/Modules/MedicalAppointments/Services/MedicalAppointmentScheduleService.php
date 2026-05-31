<?php

namespace App\Modules\MedicalAppointments\Services;

use App\Models\User;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentBlock;
use App\Modules\MedicalAppointments\Models\MedicalAppointmentSchedule;
use Illuminate\Database\Eloquent\Model;

class MedicalAppointmentScheduleService
{
    public function create(array $data, User $actor): MedicalAppointmentSchedule
    {
        return MedicalAppointmentSchedule::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id])->refresh();
    }

    public function update(MedicalAppointmentSchedule $schedule, array $data, User $actor): MedicalAppointmentSchedule
    {
        $schedule->fill($data + ['updated_by' => $actor->id])->save();
        return $schedule->refresh();
    }

    public function createBlock(array $data, User $actor): MedicalAppointmentBlock
    {
        return MedicalAppointmentBlock::query()->create($data + ['created_by' => $actor->id, 'updated_by' => $actor->id])->refresh();
    }

    public function updateBlock(MedicalAppointmentBlock $block, array $data, User $actor): MedicalAppointmentBlock
    {
        $block->fill($data + ['updated_by' => $actor->id])->save();
        return $block->refresh();
    }
}
