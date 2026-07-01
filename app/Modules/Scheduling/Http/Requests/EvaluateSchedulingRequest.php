<?php

namespace App\Modules\Scheduling\Http\Requests;

use App\Modules\Scheduling\Enums\SchedulingContextType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvaluateSchedulingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('scheduling_engine.evaluate') ?? false;
    }

    public function rules(): array
    {
        return [
            'context_type' => ['required', Rule::enum(SchedulingContextType::class)],
            'unit_id' => ['required', 'integer'],
            'patient_id' => ['nullable', 'integer'],
            'professional_id' => ['nullable', 'integer'],
            'professional_user_id' => ['nullable', 'integer'],
            'room_id' => ['nullable', 'integer'],
            'station_id' => ['nullable', 'integer'],
            'machine_id' => ['nullable', 'integer'],
            'dialysis_prescription_id' => ['nullable', 'integer'],
            'vascular_access_id' => ['nullable', 'integer'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'future_collisions' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
