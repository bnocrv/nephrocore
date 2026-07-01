<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisStationStatus;
use App\Modules\Dialysis\Enums\DialysisStationType;
use App\Modules\Dialysis\Models\DialysisStation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDialysisStationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DialysisStation::class) ?? false;
    }

    public function rules(): array
    {
        return ['room_id' => ['required', Rule::exists('dialysis_rooms', 'id')->where('unit_id', session('current_unit_id'))], 'sector_id' => ['nullable', Rule::exists('dialysis_sectors', 'id')->where('unit_id', session('current_unit_id'))], 'name' => ['required', 'string', 'max:255'], 'code' => ['required', 'string', 'max:50', Rule::unique('dialysis_stations')->where('unit_id', session('current_unit_id'))->withoutTrashed()], 'station_number' => ['required', 'integer', 'min:1', Rule::unique('dialysis_stations')->where('room_id', $this->input('room_id'))->withoutTrashed()], 'description' => ['nullable', 'string'], 'station_type' => ['required', Rule::enum(DialysisStationType::class)], 'position_x' => ['nullable', 'numeric'], 'position_y' => ['nullable', 'numeric'], 'row_label' => ['nullable', 'string', 'max:20'], 'column_label' => ['nullable', 'string', 'max:20'], 'status' => ['required', Rule::enum(DialysisStationStatus::class)], 'active' => ['nullable', 'boolean'], 'available' => ['nullable', 'boolean'], 'isolation_capable' => ['nullable', 'boolean'], 'emergency_capable' => ['nullable', 'boolean'], 'has_oxygen' => ['nullable', 'boolean'], 'has_vacuum' => ['nullable', 'boolean'], 'has_water_point' => ['nullable', 'boolean'], 'has_power_backup' => ['nullable', 'boolean']];
    }
}
