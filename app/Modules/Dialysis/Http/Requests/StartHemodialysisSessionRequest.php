<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartHemodialysisSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('start', $this->route('session')) ?? false;
    }

    public function rules(): array
    {
        return ['started_at' => ['nullable', 'date'], 'pre_weight' => ['nullable', 'numeric', 'min:0'], 'pre_systolic_bp' => ['nullable', 'integer', 'min:40', 'max:260'], 'pre_diastolic_bp' => ['nullable', 'integer', 'min:20', 'max:160'], 'pre_heart_rate' => ['nullable', 'integer', 'min:20', 'max:220'], 'pre_temperature' => ['nullable', 'numeric', 'min:30', 'max:45'], 'pre_glucose' => ['nullable', 'numeric', 'min:0'], 'pre_session_notes' => ['nullable', 'string']];
    }
}
