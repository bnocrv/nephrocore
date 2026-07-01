<?php

namespace App\Modules\NursingSAE\NIC\Http\Requests;

use App\Modules\NursingSAE\NIC\Enums\NicPrescriptionFrequency;
use App\Modules\NursingSAE\NIC\Enums\NicPrescriptionShift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkNicPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nic_intervention_id' => ['required', 'integer', 'exists:nic_interventions,id'], 'selected_activities' => ['required', 'array', 'min:1'], 'selected_activities.*' => ['integer', 'exists:nic_activities,id'], 'prescribed_frequency' => ['nullable', Rule::in(NicPrescriptionFrequency::values())], 'prescribed_shift' => ['nullable', Rule::in(NicPrescriptionShift::values())]];
    }
}
