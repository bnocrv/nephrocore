<?php

namespace App\Modules\Dialysis\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveHemodialysisIncidentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('resolve', $this->route('incident')) ?? false;
    }

    public function rules(): array
    {
        return ['outcome' => ['nullable', 'string', 'max:2000']];
    }
}
