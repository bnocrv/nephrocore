<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Enums\HemodialysisIncidentSeverity;
use App\Modules\Dialysis\Enums\HemodialysisIncidentType;
use App\Modules\Dialysis\Models\HemodialysisSessionIncident;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHemodialysisIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', [HemodialysisSessionIncident::class, $this->route('session')]) ?? false;
    }

    public function rules(): array
    {
        return ['incident_type' => ['required', Rule::enum(HemodialysisIncidentType::class)], 'severity' => ['required', Rule::enum(HemodialysisIncidentSeverity::class)], 'title' => ['required', 'max:255'], 'description' => ['required_if:severity,critical', 'nullable', 'string'], 'occurred_at' => ['nullable', 'date'], 'conduct' => ['required_if:severity,critical', 'nullable', 'string'], 'outcome' => ['nullable', 'string'], 'requires_medical_review' => ['nullable', 'boolean']];
    }
}
