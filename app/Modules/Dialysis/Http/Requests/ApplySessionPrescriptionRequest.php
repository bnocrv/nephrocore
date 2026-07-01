<?php

namespace App\Modules\Dialysis\Http\Requests;

use App\Modules\Dialysis\Models\HemodialysisSessionPrescription;
use Illuminate\Foundation\Http\FormRequest;

class ApplySessionPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('apply', [HemodialysisSessionPrescription::class, $this->route('session')]) ?? false;
    }

    public function rules(): array
    {
        return ['dialysis_prescription_id' => ['nullable', 'integer', 'exists:dialysis_prescriptions,id']];
    }
}
