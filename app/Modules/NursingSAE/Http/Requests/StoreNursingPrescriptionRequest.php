<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNursingPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['care_plan_id' => ['nullable', 'exists:nursing_care_plans,id'], 'intervention' => ['required', 'string', 'max:4000'], 'frequency' => ['required', 'string', 'max:120'], 'instructions' => ['nullable', 'string', 'max:4000'], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'status' => ['nullable', 'in:active,suspended,completed,cancelled']];
    }
}
