<?php

namespace App\Modules\NursingChecklists\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartNursingChecklistRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('nursing_checklists.run') ?? false;
    }

    public function rules(): array
    {
        return [
            'template_id' => ['required', 'integer', 'exists:nursing_checklist_templates,id'],
            'unit_id' => ['nullable', 'integer', 'exists:units,id'],
            'patient_id' => ['nullable', 'integer', 'exists:patients,id'],
            'hemodialysis_session_id' => ['nullable', 'integer', 'exists:hemodialysis_sessions,id'],
            'machine_id' => ['nullable', 'integer', 'exists:dialysis_machines,id'],
            'station_id' => ['nullable', 'integer', 'exists:dialysis_stations,id'],
        ];
    }
}
