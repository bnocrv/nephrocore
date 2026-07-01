<?php

namespace App\Modules\Clinical\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelMedicalPrescriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('medical_prescriptions.cancel') ?? false;
    }

    public function rules(): array
    {
        return ['reason' => ['required', 'string', 'min:8', 'max:1000']];
    }
}
