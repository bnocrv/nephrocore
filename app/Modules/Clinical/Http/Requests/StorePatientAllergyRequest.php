<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\AllergySeverity;
use App\Modules\Clinical\Enums\AllergyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientAllergyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('patient_allergies.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'allergy_type' => ['required', Rule::enum(AllergyType::class)],
            'allergen' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:120'],
            'reaction_description' => ['nullable', 'string', 'max:5000'],
            'severity' => ['required', Rule::enum(AllergySeverity::class)],
            'risk_level' => ['nullable', 'string', 'max:80'],
            'active' => ['nullable', 'boolean'],
            'confirmed' => ['nullable', 'boolean'],
            'requires_alert' => ['nullable', 'boolean'],
            'identified_at' => ['nullable', 'date', 'before_or_equal:today'],
            'last_reaction_at' => ['nullable', 'date', 'before_or_equal:today'],
            'precautions' => ['nullable', 'string', 'max:8000'],
            'emergency_actions' => ['nullable', 'string', 'max:8000'],
            'notes' => ['nullable', 'string', 'max:8000'],
        ];
    }
}
