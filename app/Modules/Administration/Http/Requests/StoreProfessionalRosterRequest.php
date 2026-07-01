<?php

namespace App\Modules\Administration\Http\Requests;

use App\Modules\Administration\Enums\ProfessionalRosterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfessionalRosterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('professional_rosters.create') ?? false;
    }

    public function rules(): array
    {
        return ['unit_id' => ['required', 'integer', 'exists:units,id'], 'name' => ['required', 'string', 'max:255'], 'roster_type' => ['required', Rule::enum(ProfessionalRosterType::class)], 'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'], 'notes' => ['nullable', 'string']];
    }
}
