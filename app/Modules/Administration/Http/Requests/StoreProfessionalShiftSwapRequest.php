<?php

namespace App\Modules\Administration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfessionalShiftSwapRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('professional_shift_swaps.request') ?? false;
    }

    public function rules(): array
    {
        return ['original_shift_id' => ['required', 'integer', 'exists:professional_roster_shifts,id'], 'requester_professional_id' => ['nullable', 'integer', 'exists:healthcare_professionals,id'], 'substitute_professional_id' => ['nullable', 'integer', 'exists:healthcare_professionals,id'], 'target_shift_id' => ['nullable', 'integer', 'exists:professional_roster_shifts,id'], 'reason' => ['required', 'string'], 'requester_notes' => ['nullable', 'string']];
    }
}
