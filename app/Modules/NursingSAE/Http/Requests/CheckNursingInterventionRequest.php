<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckNursingInterventionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['status' => ['required', 'in:done,not_done,postponed,refused'], 'checked_at' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:4000']];
    }
}
