<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\ProfessionalCoverageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfessionalRosterShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('professional_roster_shifts.manage') ?? false;
    }

    public function rules(): array
    {
        return ['shift_type_id' => ['nullable', 'integer', 'exists:professional_shift_types,id'], 'professional_id' => ['required', 'integer', 'exists:healthcare_professionals,id'], 'team_name' => ['nullable', 'string', 'max:255'], 'sector_id' => ['nullable', 'integer', 'exists:dialysis_sectors,id'], 'room_id' => ['nullable', 'integer', 'exists:dialysis_rooms,id'], 'role_name' => ['required', 'string', 'max:255'], 'shift_date' => ['nullable', 'date'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'coverage_type' => ['required', Rule::enum(ProfessionalCoverageType::class)], 'required' => ['nullable', 'boolean'], 'notes' => ['nullable', 'string']];
    }
}
