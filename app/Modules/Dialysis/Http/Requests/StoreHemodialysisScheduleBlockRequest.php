<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreHemodialysisScheduleBlockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('hemodialysis_schedule_blocks.manage') ?? false;
    }

    public function rules(): array
    {
        return ['block_type' => 'required|string', 'title' => 'required|string|max:160', 'reason' => 'nullable|string', 'starts_at' => 'required|date', 'ends_at' => 'required|date|after:starts_at', 'room_id' => 'nullable|exists:dialysis_rooms,id', 'station_id' => 'nullable|exists:dialysis_stations,id', 'machine_id' => 'nullable|exists:dialysis_machines,id', 'shift_id' => 'nullable|exists:hemodialysis_shifts,id', 'active' => 'nullable|boolean'];
    }
}
