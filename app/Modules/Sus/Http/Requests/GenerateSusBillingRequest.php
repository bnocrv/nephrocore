<?php

namespace App\Modules\Sus\Http\Requests;

use App\Modules\Sus\Enums\SusBillingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateSusBillingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sus_billings.generate') ?? false;
    }

    public function rules(): array
    {
        return ['competency_id' => ['required', 'exists:sus_competencies,id'], 'billing_type' => ['required', Rule::enum(SusBillingType::class)]];
    }
}
