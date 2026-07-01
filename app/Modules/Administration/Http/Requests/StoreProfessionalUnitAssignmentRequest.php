<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\ProfessionalAssignmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfessionalUnitAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('healthcare_professionals.manage_assignments') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['required', 'integer', 'exists:units,id'], 'role_name' => ['required', 'string', 'max:255'], 'assignment_type' => ['required', Rule::enum(ProfessionalAssignmentType::class)], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'active' => ['nullable', 'boolean'], 'can_attend_patients' => ['nullable', 'boolean'], 'can_prescribe' => ['nullable', 'boolean'], 'can_sign_records' => ['nullable', 'boolean'], 'can_manage_hd_sessions' => ['nullable', 'boolean']];
    }
}
