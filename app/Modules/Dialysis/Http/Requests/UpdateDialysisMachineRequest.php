<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisMachineProtocol;
use App\Modules\Dialysis\Enums\DialysisMachineStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDialysisMachineRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('machine')) ?? false;
    }

    public function rules(): array
    {
        $machine = $this->route('machine');

        return ['code' => ['required', 'max:50', Rule::unique('dialysis_machines')->where('unit_id', session('current_unit_id'))->ignore($machine?->id)->withoutTrashed()], 'name' => ['nullable', 'max:255'], 'manufacturer' => ['required', 'max:255'], 'model' => ['required', 'max:255'], 'serial_number' => ['required', 'max:255', Rule::unique('dialysis_machines', 'serial_number')->ignore($machine?->id)->withoutTrashed()], 'asset_tag' => ['nullable', 'max:100'], 'sector_id' => ['nullable', Rule::exists('dialysis_sectors', 'id')->where('unit_id', session('current_unit_id'))], 'room_id' => ['nullable', Rule::exists('dialysis_rooms', 'id')->where('unit_id', session('current_unit_id'))], 'station_id' => ['nullable', Rule::exists('dialysis_stations', 'id')->where('unit_id', session('current_unit_id'))], 'manufacture_year' => ['nullable', 'integer', 'min:1990', 'max:'.(now()->year + 1)], 'acquisition_date' => ['nullable', 'date'], 'installation_date' => ['nullable', 'date', 'after_or_equal:acquisition_date'], 'software_version' => ['nullable', 'max:100'], 'firmware_version' => ['nullable', 'max:100'], 'status' => ['required', Rule::enum(DialysisMachineStatus::class)], 'active' => ['nullable', 'boolean'], 'available' => ['nullable', 'boolean'], 'blocked' => ['nullable', 'boolean'], 'block_reason' => ['nullable', 'max:255'], 'last_preventive_maintenance_at' => ['nullable', 'date'], 'next_preventive_maintenance_at' => ['nullable', 'date'], 'last_corrective_maintenance_at' => ['nullable', 'date'], 'last_calibration_at' => ['nullable', 'date'], 'next_calibration_at' => ['nullable', 'date'], 'last_disinfection_at' => ['nullable', 'date'], 'supports_tdms' => ['nullable', 'boolean'], 'integration_identifier' => ['nullable', 'max:255'], 'network_address' => ['nullable', 'max:255'], 'communication_protocol' => ['nullable', Rule::enum(DialysisMachineProtocol::class)], 'technical_notes' => ['nullable', 'string'], 'operational_notes' => ['nullable', 'string']];
    }
}
