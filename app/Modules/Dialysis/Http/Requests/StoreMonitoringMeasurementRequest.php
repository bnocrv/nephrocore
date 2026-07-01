<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\MonitoringDataSource;
use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMonitoringMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasPermission('hemodialysis_monitoring.create_measurement') ?? false)
            && $this->user()?->can('create', [HemodialysisSessionMeasurement::class, $this->route('session')]);
    }

    public function rules(): array
    {
        return ['measured_at' => ['nullable', 'date'], 'source' => ['nullable', Rule::enum(MonitoringDataSource::class)], 'systolic_bp' => ['nullable', 'integer', 'min:0'], 'diastolic_bp' => ['nullable', 'integer', 'min:0'], 'heart_rate' => ['nullable', 'integer', 'min:0'], 'temperature' => ['nullable', 'numeric'], 'glucose' => ['nullable', 'numeric'], 'blood_flow_rate' => ['nullable', 'integer', 'min:0'], 'dialysate_flow_rate' => ['nullable', 'integer', 'min:0'], 'venous_pressure' => ['nullable', 'integer'], 'arterial_pressure' => ['nullable', 'integer'], 'transmembrane_pressure' => ['nullable', 'integer'], 'conductivity' => ['nullable', 'numeric'], 'ultrafiltration_volume' => ['nullable', 'numeric', 'min:0'], 'alarm_code' => ['nullable', 'string', 'max:100'], 'alarm_message' => ['nullable', 'string', 'max:255'], 'notes' => ['nullable', 'string']];
    }
}
