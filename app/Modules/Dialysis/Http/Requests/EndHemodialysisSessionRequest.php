<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EndHemodialysisSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('end', $this->route('session')) ?? false;
    }

    public function rules(): array
    {
        return ['ended_at' => ['nullable', 'date'], 'post_weight' => ['nullable', 'numeric', 'min:0'], 'achieved_ultrafiltration' => ['nullable', 'numeric', 'min:0'], 'post_systolic_bp' => ['nullable', 'integer', 'min:40', 'max:260'], 'post_diastolic_bp' => ['nullable', 'integer', 'min:20', 'max:160'], 'post_heart_rate' => ['nullable', 'integer', 'min:20', 'max:220'], 'post_temperature' => ['nullable', 'numeric', 'min:30', 'max:45'], 'post_glucose' => ['nullable', 'numeric', 'min:0'], 'post_session_notes' => ['nullable', 'string'], 'clinical_notes' => ['nullable', 'string'], 'nursing_notes' => ['nullable', 'string']];
    }
}
