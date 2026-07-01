<?php

namespace App\Modules\Sus\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSusApacRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sus_apacs.create') ?? false;
    }

    public function rules(): array
    {
        return ['patient_id' => ['required', 'exists:patients,id'], 'competency_id' => ['required', 'exists:sus_competencies,id'], 'apac_number' => ['nullable', 'string', 'max:100'], 'authorization_number' => ['nullable', 'string', 'max:100'], 'procedure_code' => ['required', 'string', 'max:30'], 'procedure_name' => ['required', 'string', 'max:255'], 'start_date' => ['required', 'date'], 'end_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'approved_sessions' => ['nullable', 'integer', 'min:1'], 'physician_id' => ['nullable', 'exists:healthcare_professionals,id'], 'notes' => ['nullable', 'string'], 'metadata' => ['nullable', 'array']];
    }
}
