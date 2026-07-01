<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Models\HemodialysisSessionPrescription;
use Illuminate\Foundation\Http\FormRequest;

class OverrideSessionPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('override', [HemodialysisSessionPrescription::class, $this->route('session')]) ?? false;
    }

    public function rules(): array
    {
        return [
            'dialysis_prescription_id' => ['required', 'integer', 'exists:dialysis_prescriptions,id'],
            'override_reason' => ['required', 'string', 'max:1000'],
            'override_data' => ['required', 'array', 'min:1'],
            'override_data.*' => ['nullable'],
        ];
    }
}
