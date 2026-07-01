<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNursingCarePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['diagnosis_id' => ['nullable', 'exists:nursing_diagnoses,id'], 'goal' => ['required', 'string', 'max:4000'], 'expected_outcome' => ['required', 'string', 'max:4000'], 'target_date' => ['nullable', 'date'], 'priority' => ['required', 'in:low,medium,high,critical'], 'status' => ['nullable', 'in:active,achieved,overdue,cancelled'], 'responsible_id' => ['nullable', 'exists:users,id']];
    }
}
