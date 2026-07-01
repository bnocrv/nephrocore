<?php

namespace App\Modules\Sus\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreSusCompetencyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sus_competencies.manage') ?? false;
    }

    public function rules(): array
    {
        return ['month' => ['required', 'integer', 'between:1,12'], 'year' => ['required', 'integer', 'between:2020,2100'], 'metadata' => ['nullable', 'array']];
    }
}
