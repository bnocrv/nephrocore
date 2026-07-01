<?php

namespace App\Modules\NursingSAE\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNursingEvolutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['session_id' => ['nullable', 'exists:hemodialysis_sessions,id'], 'evolution_type' => ['required', 'in:admission,pre_session,intra_session,post_session,incident,discharge,review'], 'subjective' => ['nullable', 'string', 'max:4000'], 'objective' => ['nullable', 'string', 'max:4000'], 'assessment' => ['required', 'string', 'max:4000'], 'plan' => ['nullable', 'string', 'max:4000'], 'notes' => ['nullable', 'string', 'max:4000'], 'recorded_at' => ['nullable', 'date']];
    }
}
