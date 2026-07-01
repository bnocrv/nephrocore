<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpenNursingSAERequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['patient_id' => ['required', 'exists:patients,id'], 'session_id' => ['nullable', 'exists:hemodialysis_sessions,id'], 'opened_at' => ['nullable', 'date']];
    }
}
