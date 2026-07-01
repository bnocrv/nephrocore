<?php

namespace App\Modules\NursingSAE\NIC\Http\Requests;

use App\Modules\NursingSAE\NIC\Enums\NicPrescriptionFrequency;
use App\Modules\NursingSAE\NIC\Enums\NicPrescriptionShift;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNicPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['nic_intervention_id' => ['required', 'integer', 'exists:nic_interventions,id'], 'care_plan_id' => ['nullable', 'integer', 'exists:nursing_care_plans,id'], 'selected_activities' => ['required', 'array', 'min:1'], 'selected_activities.*' => ['integer', 'exists:nic_activities,id'], 'prescribed_frequency' => ['required', Rule::in(NicPrescriptionFrequency::values())], 'prescribed_shift' => ['required', Rule::in(NicPrescriptionShift::values())], 'assigned_to' => ['nullable', 'integer', 'exists:users,id'], 'scheduled_at' => ['nullable', 'date'], 'instructions' => ['nullable', 'string', 'max:4000'], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'status' => ['nullable', 'in:active,suspended,completed,cancelled']];
    }
}
