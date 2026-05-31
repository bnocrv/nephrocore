<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\DialysisPrescriptionAnticoagulationType;
use App\Modules\Dialysis\Models\DialysisPrescription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDialysisPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', DialysisPrescription::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'vascular_access_id' => ['nullable', 'integer'],
            'prescribed_at' => ['nullable', 'date'],
            'valid_from' => ['required', 'date'],
            'valid_until' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'session_duration_minutes' => ['required', 'integer', 'min:60', 'max:480'],
            'sessions_per_week' => ['nullable', 'integer', 'min:1', 'max:7'],
            'dry_weight' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'target_ultrafiltration' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'blood_flow_rate' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'dialysate_flow_rate' => ['nullable', 'integer', 'min:0', 'max:1500'],
            'dialyzer' => ['nullable', 'string', 'max:120'],
            'dialyzer_surface_area' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'dialyzer_membrane' => ['nullable', 'string', 'max:120'],
            'bloodline_type' => ['nullable', 'string', 'max:120'],
            'sodium' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'potassium' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'calcium' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'bicarbonate' => ['nullable', 'numeric', 'min:0', 'max:80'],
            'magnesium' => ['nullable', 'numeric', 'min:0', 'max:10'],
            'glucose' => ['nullable', 'numeric', 'min:0', 'max:300'],
            'dialysate_temperature' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'conductivity' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'anticoagulation_type' => ['required', Rule::enum(DialysisPrescriptionAnticoagulationType::class)],
            'heparin_initial_dose' => ['nullable', 'numeric', 'min:0'],
            'heparin_maintenance_dose' => ['nullable', 'numeric', 'min:0'],
            'heparin_stop_before_end_minutes' => ['nullable', 'integer', 'min:0', 'max:360'],
            'anticoagulation_notes' => ['nullable', 'string'],
            'nursing_instructions' => ['nullable', 'string'],
            'medical_instructions' => ['nullable', 'string'],
            'restrictions' => ['nullable', 'string'],
            'clinical_alerts' => ['nullable', 'string'],
            'requires_medical_review' => ['nullable', 'boolean'],
        ];
    }
}
