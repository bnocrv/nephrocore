<?php

namespace App\Http\Requests\Clinical;

use App\Enums\ClinicalEvolutionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClinicalEvolutionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clinical_records.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'evolution_type' => ['required', Rule::enum(ClinicalEvolutionType::class)],
            'content' => ['required', 'string', 'min:5'],
            'visibility' => ['required', Rule::in(['team', 'restricted'])],
        ];
    }
}
