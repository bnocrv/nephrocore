<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleHemodialysisOccurrenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('hemodialysis_schedule.reschedule') ?? false;
    }

    public function rules(): array
    {
        return ['occurrence_date' => 'required|date', 'shift_id' => 'required|exists:hemodialysis_shifts,id', 'room_id' => 'required|exists:dialysis_rooms,id', 'station_id' => 'required|exists:dialysis_stations,id', 'machine_id' => 'nullable|exists:dialysis_machines,id'];
    }
}
