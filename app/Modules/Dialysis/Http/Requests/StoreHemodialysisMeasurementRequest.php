<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Models\HemodialysisSessionMeasurement;
use Illuminate\Foundation\Http\FormRequest;

class StoreHemodialysisMeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [HemodialysisSessionMeasurement::class, $this->route('session')]) ?? false;
    }

    public function rules(): array
    {
        return ['measured_at' => ['nullable', 'date'], 'systolic_bp' => ['nullable', 'integer', 'min:40', 'max:260'], 'diastolic_bp' => ['nullable', 'integer', 'min:20', 'max:160'], 'heart_rate' => ['nullable', 'integer', 'min:20', 'max:220'], 'temperature' => ['nullable', 'numeric', 'min:30', 'max:45'], 'glucose' => ['nullable', 'numeric', 'min:0'], 'blood_flow_rate' => ['nullable', 'integer', 'min:0'], 'dialysate_flow_rate' => ['nullable', 'integer', 'min:0'], 'venous_pressure' => ['nullable', 'integer'], 'arterial_pressure' => ['nullable', 'integer'], 'transmembrane_pressure' => ['nullable', 'integer'], 'conductivity' => ['nullable', 'numeric'], 'ultrafiltration_volume' => ['nullable', 'numeric', 'min:0'], 'notes' => ['nullable', 'string'], 'critical_reason' => ['nullable', 'string', 'max:255']];
    }
}
