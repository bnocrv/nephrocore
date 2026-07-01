<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\ProfessionalTeamRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfessionalTeamMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('healthcare_professionals.manage_teams') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['required', 'integer', 'exists:units,id'], 'team_name' => ['required', 'string', 'max:255'], 'professional_id' => ['required', 'integer', 'exists:healthcare_professionals,id'], 'team_role' => ['required', Rule::enum(ProfessionalTeamRole::class)], 'active' => ['nullable', 'boolean']];
    }
}
