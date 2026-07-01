<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class FinalizeMedicalPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_prescriptions.finalize') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
