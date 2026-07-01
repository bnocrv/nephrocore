<?php

namespace App\Modules\Clinical\Http\Requests;

use App\Modules\Clinical\Enums\DurationUnit;
use App\Modules\Clinical\Enums\MedicationFrequency;
use App\Modules\Clinical\Enums\MedicationRoute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMedicalPrescriptionItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_prescription_items.manage') ?? false;
    }

    public function rules(): array
    {
        return ['medication_name' => ['required', 'string', 'max:255'], 'generic_name' => ['nullable', 'string', 'max:255'], 'therapeutic_class' => ['nullable', 'string', 'max:255'], 'dosage' => ['required', 'string', 'max:80'], 'dosage_unit' => ['required', 'string', 'max:80'], 'route' => ['required', Rule::enum(MedicationRoute::class)], 'frequency' => ['required', Rule::enum(MedicationFrequency::class)], 'administration_schedule' => ['nullable', 'string', 'max:255'], 'duration_value' => ['nullable', 'integer', 'min:1'], 'duration_unit' => ['nullable', Rule::enum(DurationUnit::class)], 'starts_at' => ['nullable', 'date'], 'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'], 'instructions' => ['nullable', 'string'], 'nursing_instructions' => ['nullable', 'string']];
    }
}
