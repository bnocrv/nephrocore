<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNursingDiagnosisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['diagnosis_code' => ['nullable', 'string', 'max:40'], 'title' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:4000'], 'related_factors' => ['nullable', 'string', 'max:4000'], 'defining_characteristics' => ['nullable', 'string', 'max:4000'], 'priority' => ['required', 'in:low,medium,high,critical'], 'status' => ['nullable', 'in:active,resolved,suspended']];
    }
}
